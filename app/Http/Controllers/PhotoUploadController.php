<?php

namespace App\Http\Controllers;

use App\Services\PhotoService;
use App\Services\RegistrationLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PhotoUploadController extends Controller
{
    protected $photoService;

    /** @var RegistrationLogService */
    protected $registrationLog;

    public function __construct(PhotoService $photoService, RegistrationLogService $registrationLog)
    {
        $this->photoService = $photoService;
        $this->registrationLog = $registrationLog;
    }

    public function upload(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'photos.*' => 'required|image|mimes:jpeg,png,jpg|max:10240',
            'znak_auto' => 'required|string'
        ]);

        if ($validator->fails()) {
            $this->registrationLog->warning('photo.upload.validation_failed', [
                'errors' => $validator->errors()->toArray(),
            ], $request);

            return response()->json([
                'success' => false,
                'error' => $validator->errors()->first(),
                'files' => [],
                'total' => 0,
            ], 422);
        }

        try {
            $result = $this->photoService->uploadPhotos($request->file('photos'), $request->znak_auto);
            $success = true;
            $error = '';
            if(!empty($result['error'])){
                $success = false;
                $error = $result['error'];
                $this->registrationLog->warning('photo.upload.rejected', [
                    'error' => $error,
                    'total' => isset($result['total']) ? $result['total'] : null,
                ], $request);
            } else {
                $this->registrationLog->info('photo.upload.success', [
                    'uploaded' => count(isset($result['files']) ? $result['files'] : []),
                    'total' => isset($result['total']) ? $result['total'] : null,
                ], $request);
            }
            return response()->json([
                'success' => $success,
                'error' => $error,
                'files' => isset($result['files']) ? $result['files'] : [],
                'previews' => isset($result['previews']) ? $result['previews'] : [],
                'total' => isset($result['total']) ? $result['total'] : count(isset($result['files']) ? $result['files'] : []),
            ]);
        } catch (\Exception $e) {
            $this->registrationLog->error('photo.upload.exception', [
                'message' => $e->getMessage(),
            ], $request);

            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'files' => [],
                'total' => 0,
            ], 422);
        }
    }

    public function getUploaded(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'znak_auto' => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'error' => $validator->errors()->first(),
                'files' => [],
                'total' => 0,
            ], 422);
        }

        $uploaded = $this->photoService->getUploadedPhotosWithPreviews($request->znak_auto);
        
        return response()->json([
            'success' => true,
            'files' => $uploaded['files'],
            'previews' => $uploaded['previews'],
            'total' => count($uploaded['files'])
        ]);
    }

    public function delete(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'znak_auto' => 'required|string',
            'filename' => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => $validator->errors()->first()
            ], 422);
        }

        $this->photoService->deletePhoto($request->znak_auto, $request->filename);

        $this->registrationLog->info('photo.delete.success', [
            'filename' => $request->filename,
        ], $request);
        
        return response()->json(['success' => true]);
    }
}
