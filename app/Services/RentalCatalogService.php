<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class RentalCatalogService
{
    public function save(Model $model, array $data, array $images = []): void
    {
        $newPaths = [];
        try {
            $urls = $data['image_urls'] ?? $model->image_urls ?? [];
            foreach ($images as $image) {
                /** @var UploadedFile $image */
                $filename = Str::uuid().'.'.$image->guessExtension();
                $path = $image->storeAs('rental-images', $filename, 'public');
                if (! $path) throw new \RuntimeException('Unable to save rental photo.');
                $newPaths[] = $path;
                $urls[] = route('api.v1.rental-images.show', ['image' => $filename]);
            }
            unset($data['images']);
            $data['image_urls'] = $urls;
            DB::transaction(function () use ($model, $data): void {
                $model->fill($data);
                if (! $model->save()) throw new \RuntimeException('Unable to save rental data.');
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($newPaths);
            throw $exception;
        }
    }
}
