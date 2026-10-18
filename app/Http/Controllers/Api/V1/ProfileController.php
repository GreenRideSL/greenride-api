<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Http\Resources\ProfileResource;
use App\Models\User;
use App\Services\ProgressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ProfileController extends Controller
{
    public function show(Request $request, ProgressService $progress): JsonResponse
    {
        $user = $request->user();
        Gate::forUser($user)->authorize('view', $user);
        $user->load('profile');

        return response()->json(['success' => true, 'data' => ['profile' => new ProfileResource($user), 'summary' => $progress->summary($user)]]);
    }

    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        Gate::forUser($user)->authorize('update', $user);
        $data = $request->validated();
        if (array_key_exists('email', $data)) {
            $user->email = $data['email'];
            $user->email_verified_at = null;
            $user->save();
            unset($data['email']);
        } $user->profile()->updateOrCreate(['user_id' => $user->id], $data);

        return response()->json(['success' => true, 'data' => ['profile' => new ProfileResource($user->fresh('profile'))]]);
    }
}
