<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Auto;
use App\Services\PhotoService;
use Illuminate\Support\Facades\Storage;

class RestoreAdminPhotos extends Command
{
    protected $signature = 'restore:admin-photos {id_auto}';
    protected $description = 'Восстановить фото в админку из временного хранилища по id_auto';

    public function handle()
    {
        $id_auto = $this->argument('id_auto');
        $this->info("Получен id_auto: $id_auto");

        $auto = Auto::find($id_auto);
        if (!$auto) {
            $this->error("Авто с id_auto=$id_auto не найдено!");
            return 1;
        }
        $znak_auto = $auto->znak_auto;
        $this->info("Госномер: $znak_auto");

        // Пути в админке
        $admBase = base_path('../../adm-kaluga-26');
        $originalDir = "$admBase/original_photos/$id_auto";
        $processedDir = "$admBase/photos/$id_auto";

        $originalExists = is_dir($originalDir) && count(glob("$originalDir/*"));
        $processedExists = is_dir($processedDir) && count(glob("$processedDir/*"));

        $this->info("Папка original_photos: " . ($originalExists ? 'есть' : 'нет'));
        $this->info("Папка photos: " . ($processedExists ? 'есть' : 'нет'));

        if ($originalExists && $processedExists) {
            $this->info('Фотографии уже есть в админке. Действий не требуется.');
            return 0;
        }

        // Проверяем временные фото
        $photoService = new PhotoService();
        $tempCount = $photoService->getTempPhotosCount($znak_auto);
        $this->info("Временных фото найдено: $tempCount");
        if ($tempCount == 0) {
            $this->error('Временных фото не найдено. Восстановление невозможно.');
            return 2;
        }

        $this->info('Начинаю перенос временных фото в админку...');
        $stored = $photoService->moveTempPhotosToPermanent($znak_auto, $id_auto);
        foreach ($stored as $i => $file) {
            $this->info("[{$i}] Оригинал: {$file['original']}");
            $this->info("[{$i}] Обработано: {$file['processed']}");
        }
        $this->info('Перенос завершён.');
        return 0;
    }
} 