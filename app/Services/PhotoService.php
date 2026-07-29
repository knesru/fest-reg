<?php

namespace App\Services;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PhotoService
{
    private $originalPath;
    private $processedPath;
    private $allowedTypes = [IMAGETYPE_GIF, IMAGETYPE_JPEG, IMAGETYPE_PNG];
    private $minWidth = 800;
    private $minHeight = 600;
    private $maxFileSize = 10 * 1024 * 1024; // 10MB
    private $targetWidth = 1024;
    private $quality = 75;

    public function __construct()
    {
        $this->originalPath = Config::get('photos.paths.original');
        $this->processedPath = Config::get('photos.paths.processed');
    }

    public function validateAndStore($files, $id_auto)
    {
        $storedFiles = [];
        
        foreach ($files as $n=>$file) {
            if (!$this->validateFile($file)) {
                continue;
            }

            $originalName = $file->getClientOriginalName();
            $extension = $file->getClientOriginalExtension();
            $hash = sha1($id_auto);
            
            // Создаем директории если их нет
            $this->ensureDirectoryExists($this->originalPath . '/' . $id_auto);
            $this->ensureDirectoryExists($this->processedPath . '/' . $id_auto);
            
            // Сохраняем оригинал
            $originalPath = "{$this->originalPath}/{$id_auto}/{($n+1)}.{$extension}";
            copy($file->getRealPath(), $originalPath);
            
            // Обрабатываем и сохраняем оптимизированную версию
            $image = $this->processImage($file);
            $processedPath = "{$this->processedPath}/{$id_auto}/{($n+1)}.jpg";
            file_put_contents($processedPath, $image);
            
            $storedFiles[] = [
                'original' => $originalPath,
                'processed' => $processedPath
            ];
        }
        
        return $storedFiles;
    }

    private function validateFile($file)
    {
        if ($file->getSize() > $this->maxFileSize) {
            Log::info('PHOTO: size'.$file->getSize());
            return false;
        }

        $imageInfo = getimagesize($file->getRealPath());
        if (!$imageInfo || !in_array($imageInfo[2], $this->allowedTypes)) {
            Log::info('PHOTO: type'.print_r($imageInfo,1));
            return false;
        }

        if ($imageInfo[0] < $this->minWidth || $imageInfo[1] < $this->minHeight) {
            Log::info('PHOTO: wh'.print_r($imageInfo[0],1));
            return false;
        }

        return true;
    }

    private function processImage($filePath)
    {
        $imageInfo = getimagesize($filePath);
        $source = null;

        switch ($imageInfo[2]) {
            case IMAGETYPE_GIF:
                $source = imagecreatefromgif($filePath);
                break;
            case IMAGETYPE_JPEG:
                $source = imagecreatefromjpeg($filePath);
                break;
            case IMAGETYPE_PNG:
                $source = imagecreatefrompng($filePath);
                break;
        }

        if (!$source) {
            return false;
        }

        $width = $this->targetWidth;
        $height = round($imageInfo[1] * $width / $imageInfo[0]);
        
        $target = imagecreatetruecolor($width, $height);
        imagecopyresampled($target, $source, 0, 0, 0, 0, $width, $height, $imageInfo[0], $imageInfo[1]);
        
        ob_start();
        imagejpeg($target, null, $this->quality);
        $image = ob_get_clean();
        
        imagedestroy($source);
        imagedestroy($target);
        
        return $image;
    }

    private function ensureDirectoryExists($path)
    {
        if (!file_exists($path)) {
            mkdir($path, 0755, true);
        }
    }

    public function uploadPhotos($photos, $znakAuto)
    {
        $tempDir = 'temp_photos/' . md5($znakAuto);
        
        if (!Storage::exists($tempDir)) {
            Storage::makeDirectory($tempDir);
        }

        $uploadedFiles = [];
        $previews = [];
        foreach ($photos as $photo) {
            $filename = Str::random(40) . '.' . $photo->getClientOriginalExtension();
            $photo->storeAs($tempDir, $filename);
            $uploadedFiles[] = $filename;
            $previews[] = $this->makePreviewDataUrl(
                storage_path('app/' . $tempDir . '/' . $filename)
            );
        }

        // Получаем список уже загруженных файлов
        $existingFiles = Storage::files($tempDir);
        $totalFiles = count($existingFiles);

        $error = '';
        if ($totalFiles > 10) {
            // Если превысили лимит, удаляем последние загруженные
            $filesToDelete = array_slice($uploadedFiles, 0, $totalFiles - 10);
            foreach ($filesToDelete as $file) {
                Storage::delete($tempDir . '/' . $file);
            }
            $error = 'Превышен лимит в 10 фотографий';
        }

        return [
            'error' => $error,
            'files' => $uploadedFiles,
            'previews' => $previews,
            'total' => $totalFiles
        ];
    }

    /**
     * @param string $znakAuto
     * @return array{files: array, previews: array}
     */
    public function getUploadedPhotosWithPreviews($znakAuto)
    {
        $tempDir = 'temp_photos/' . md5($znakAuto);
        if (!Storage::exists($tempDir)) {
            return ['files' => [], 'previews' => []];
        }

        $files = [];
        $previews = [];
        foreach (Storage::files($tempDir) as $file) {
            $filename = basename($file);
            $files[] = $filename;
            $previews[] = $this->makePreviewDataUrl(storage_path('app/' . $file));
        }

        return ['files' => $files, 'previews' => $previews];
    }

    /**
     * @param string $absolutePath
     * @return string
     */
    private function makePreviewDataUrl($absolutePath)
    {
        if (!is_file($absolutePath)) {
            return '';
        }

        $imageInfo = @getimagesize($absolutePath);
        if (!$imageInfo) {
            return '';
        }

        $source = null;
        switch ($imageInfo[2]) {
            case IMAGETYPE_GIF:
                $source = @imagecreatefromgif($absolutePath);
                break;
            case IMAGETYPE_JPEG:
                $source = @imagecreatefromjpeg($absolutePath);
                break;
            case IMAGETYPE_PNG:
                $source = @imagecreatefrompng($absolutePath);
                break;
        }

        if (!$source) {
            return '';
        }

        $target = imagecreatetruecolor(64, 64);
        $white = imagecolorallocate($target, 255, 255, 255);
        imagefill($target, 0, 0, $white);

        $srcW = $imageInfo[0];
        $srcH = $imageInfo[1];
        $scale = min(64 / $srcW, 64 / $srcH);
        $dstW = (int) round($srcW * $scale);
        $dstH = (int) round($srcH * $scale);
        $dstX = (int) floor((64 - $dstW) / 2);
        $dstY = (int) floor((64 - $dstH) / 2);

        imagecopyresampled($target, $source, $dstX, $dstY, 0, 0, $dstW, $dstH, $srcW, $srcH);

        ob_start();
        imagejpeg($target, null, 75);
        $preview = ob_get_clean();

        imagedestroy($source);
        imagedestroy($target);

        if ($preview === false || $preview === '') {
            return '';
        }

        return 'data:image/jpeg;base64,' . base64_encode($preview);
    }

    public function getUploadedPhotos($znakAuto)
    {
        $tempDir = 'temp_photos/' . md5($znakAuto);
        $files = Storage::files($tempDir);
        
        return array_map(function($file) {
            return basename($file);
        }, $files);
    }

    public function deletePhoto($znakAuto, $filename)
    {
        $tempDir = 'temp_photos/' . md5($znakAuto);
        Storage::delete($tempDir . '/' . $filename);
    }

    public function getTempPhotosCount($znakAuto)
    {
        $tempDir = 'temp_photos/' . md5($znakAuto);
        if (!Storage::exists($tempDir)) {
            return 0;
        }
        return count(Storage::files($tempDir));
    }

    public function moveTempPhotosToPermanent($znakAuto, $id_auto)
    {
        $tempDir = 'temp_photos/' . md5($znakAuto);
        if (!Storage::exists($tempDir)) {
            return [];
        }

        $files = Storage::files($tempDir);
        $storedFiles = [];

        foreach ($files as $index => $file) {
            $extension = pathinfo($file, PATHINFO_EXTENSION);
            if(mb_strtolower($extension)==='jpeg'){
                $extension = 'jpg';
            }
            
            // Создаем директории если их нет
            $this->ensureDirectoryExists($this->originalPath . '/' . $id_auto);
            $this->ensureDirectoryExists($this->processedPath . '/' . $id_auto);
            
            // Получаем содержимое временного файла
            $fileContent = Storage::get($file);
            
            // Сохраняем оригинал
            $originalPath = "{$this->originalPath}/{$id_auto}/" . ($index + 1) . ".{$extension}";
            file_put_contents($originalPath, $fileContent);
            
            // Обрабатываем и сохраняем оптимизированную версию
            $image = $this->processImage($originalPath);
            $processedPath = "{$this->processedPath}/{$id_auto}/" . ($index + 1) . ".jpg";
            file_put_contents($processedPath, $image);
            
            $storedFiles[] = [
                'original' => $originalPath,
                'processed' => $processedPath
            ];
        }

        // Удаляем временную директорию
        Storage::deleteDirectory($tempDir);
        
        return $storedFiles;
    }
} 