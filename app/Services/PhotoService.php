<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class PhotoService
{
    public function store(UploadedFile $file, bool $landscape = false): string
    {
        $field = $landscape ? 'images' : 'avatar';
        if (! extension_loaded('gd')) {
            throw ValidationException::withMessages([$field => 'Photo uploads are temporarily unavailable. Please try again later.']);
        }

        $source = @imagecreatefromstring($file->getContent());
        if ($source === false) {
            throw ValidationException::withMessages([$field => 'Please select a valid JPEG, PNG or WebP photo.']);
        }

        try {
            $unit = $landscape ? 16 : 1;
            $width = max($unit, intdiv(min(1024, imagesx($source)), $unit) * $unit);
            do {
                $height = $landscape ? intdiv($width, 16) * 9 : $width;
                $image = imagecreatetruecolor($width, $height);
                // Flatten transparency onto white and strip metadata by re-encoding.
                imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
                imagecopyresampled($image, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));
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
                $width = max($unit, intdiv((int) floor($width * 0.75), $unit) * $unit);
            } while (strlen($bytes) > 200 * 1024);

            $directory = $landscape ? 'rental-images' : 'user-avatars';
            $path = $directory.'/'.Str::uuid().'.jpg';
            $disk = Storage::disk('public');
            if (! $disk->put($path, $bytes)) {
                throw new RuntimeException('Unable to save the photo.');
            }
            if (! $disk->exists($path) || $disk->size($path) !== strlen($bytes)) {
                $disk->delete($path);
                throw new RuntimeException('Unable to verify the saved photo.');
            }

            return $path;
        } finally {
            imagedestroy($source);
        }
    }
}
