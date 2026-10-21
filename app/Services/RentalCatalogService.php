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
    public function __construct(private PhotoService $photos) {}

    public function save(Model $model, array $data, array $images = []): void
    {
        $newPaths = [];
        try {
            $urls = $data['image_urls'] ?? $model->image_urls ?? [];
            foreach ($images as $image) {
                /** @var UploadedFile $image */
                $path = $this->photos->store($image, landscape: true);
                $newPaths[] = $path;
                $urls[] = route('api.v1.rental-images.show', ['image' => basename($path)]);
            }
            unset($data['images']);
            $data['image_urls'] = $urls;
            DB::transaction(function () use ($model, $data): void {
                $creating = ! $model->exists;
                $model->fill($data);
                if (! $model->save()) throw new \RuntimeException('Unable to save rental data.');
                if ($creating) {
                    $prefix = str_pad(substr(preg_replace('/[^A-Z]/', '', Str::upper(Str::ascii($model->name))), 0, 2), 2, 'X');
                    $number = str_pad((string) $model->id, 3, '0', STR_PAD_LEFT);
                    // Allow an extra digit if a legacy/custom ID already uses this value.
                    while ($model->newQuery()->where('public_id', $prefix.$number)->exists()) {
                        $number = '0'.$number;
                    }
                    $model->public_id = $prefix.$number;
                    if (! $model->save()) throw new \RuntimeException('Unable to save rental ID.');
                }
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($newPaths);
            throw $exception;
        }
    }
}
