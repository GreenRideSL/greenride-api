<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class UserPhotoService
{
    public function store(UploadedFile $file): string
    {
        if (! extension_loaded('gd')) {
            throw ValidationException::withMessages(['avatar' => 'Photo uploads are temporarily unavailable. Please try again later.']);
        }

        $source = @imagecreatefromstring($file->getContent());
        if ($source === false) {
            throw ValidationException::withMessages(['avatar' => 'Please select a valid JPEG, PNG or WebP photo.']);
        }

        try {
            $side = min(1024, imagesx($source));
            do {
                $image = imagecreatetruecolor($side, $side);
                // Flatten transparency onto white and strip metadata by re-encoding.
                imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
                imagecopyresampled($image, $source, 0, 0, 0, 0, $side, $side, imagesx($source), imagesy($source));
                try {
                    for ($quality = 90; $quality >= 40; $quality -= 5) {
                        ob_start();
                        try {
                            imagejpeg($image, null, $quality);
                            $bytes = ob_get_contents();
                        } finally {
                            ob_end_clean();
                        }
                        if (strlen($bytes) <= 200 * 1024) {
                            break;
                        }
                    }
                } finally {
                    imagedestroy($image);
                }
                $side = (int) floor($side * 0.75);
            } while (strlen($bytes) > 200 * 1024);

            $path = 'user-avatars/'.Str::uuid().'.jpg';
            $disk = Storage::disk('public');
            if (! $disk->put($path, $bytes)) {
                throw new RuntimeException('Unable to save the user photo.');
            }
            if (! $disk->exists($path) || $disk->size($path) !== strlen($bytes)) {
                $disk->delete($path);
                throw new RuntimeException('Unable to verify the saved user photo.');
            }

            return $path;
        } finally {
            imagedestroy($source);
        }
    }
}
