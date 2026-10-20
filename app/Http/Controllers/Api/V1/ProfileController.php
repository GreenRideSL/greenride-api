<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Http\Resources\ProfileResource;
use App\Services\ProgressService;
use App\Services\UserPhotoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ProfileController extends Controller
{
    public function show(Request $request, ProgressService $progress): JsonResponse
    {
        $user = $request->user();
        Gate::forUser($user)->authorize('view', $user);
        $user->load('profile');

        return response()->json(['success' => true, 'data' => ['profile' => new ProfileResource($user), 'summary' => $progress->summary($user)]]);
    }

    public function update(UpdateProfileRequest $request, UserPhotoService $photos): JsonResponse
    {
        $user = $request->user();
        Gate::forUser($user)->authorize('update', $user);
        $data = $request->safe()->except(['avatar']);
        $oldPhoto = $user->avatar_path;
        $newPhoto = $request->hasFile('avatar') ? $photos->store($request->file('avatar')) : null;
        try {
            DB::transaction(function () use ($user, $data, $newPhoto): void {
                if (array_key_exists('email', $data)) {
                    if ($user->email !== $data['email']) {
                        $user->email = $data['email'];
                        $user->email_verified_at = null;
                    }
                    unset($data['email']);
                }
                if ($newPhoto !== null) {
                    $user->avatar_path = $newPhoto;
                }
                $user->save();
                $user->profile()->updateOrCreate(['user_id' => $user->id], $data);
            });
        } catch (Throwable $exception) {
            if ($newPhoto !== null) {
                Storage::disk('public')->delete($newPhoto);
            }
            throw $exception;
        }
        if ($newPhoto !== null && $oldPhoto !== null) {
            Storage::disk('public')->delete($oldPhoto);
        }

        return response()->json(['success' => true, 'data' => [
            'profile' => new ProfileResource($user->fresh('profile')),
            'avatar_updated' => $newPhoto !== null,
        ]]);
    }
}
