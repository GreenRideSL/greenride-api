<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\SaveUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\PhotoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Throwable;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', User::class);
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'role' => ['nullable', Rule::in([User::ROLE_RIDER, User::ROLE_PROVIDER, User::ROLE_ADMIN])],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $users = User::query()->when($filters['role'] ?? null, fn ($query, $role) => $query->where('role', $role));
        if (($search = trim($filters['q'] ?? '')) !== '') {
            $id = preg_replace('/^#?[UPA]-/i', '', $search);
            $users->where(function ($query) use ($search, $id): void {
                $query->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%')->orWhere('role', 'like', '%'.$search.'%');
                if (ctype_digit($id)) {
                    $query->orWhere('id', (int) $id);
                }
            });
        }
        $page = $users->orderByDesc('id')->paginate($filters['per_page'] ?? 50);

        return response()->json(['success' => true, 'data' => UserResource::collection($page), 'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total(), 'total_users' => User::count()]]);
    }

    public function store(SaveUserRequest $request, PhotoService $photos): JsonResponse
    {
        Gate::authorize('create', User::class);
        $user = new User($request->safe()->only(['name', 'email', 'password', 'role']));
        $this->save($request, $user, $photos);

        return response()->json(['success' => true, 'data' => new UserResource($user)], 201);
    }

    public function update(SaveUserRequest $request, User $user, PhotoService $photos): JsonResponse
    {
        Gate::authorize('update', $user);
        if ($user->email !== $request->validated('email')) {
            $user->email_verified_at = null;
        }
        $user->fill($request->safe()->only(['name', 'email']));
        $this->save($request, $user, $photos);

        return response()->json(['success' => true, 'data' => new UserResource($user)]);
    }

    private function save(SaveUserRequest $request, User $user, PhotoService $photos): void
    {
        $oldPhoto = $user->avatar_path;
        $newPhoto = $request->hasFile('avatar') ? $photos->store($request->file('avatar')) : null;
        try {
            if ($newPhoto !== null) {
                $user->avatar_path = $newPhoto;
            }
            $user->save();
        } catch (Throwable $exception) {
            if ($newPhoto !== null) {
                Storage::disk('public')->delete($newPhoto);
            }
            throw $exception;
        }
        if ($newPhoto !== null && $oldPhoto !== null) {
            Storage::disk('public')->delete($oldPhoto);
        }
    }

    public function destroy(User $user): JsonResponse
    {
        Gate::authorize('delete', $user);
        DB::transaction(function () use ($user): void {
            abort_if($user->rentalShop()->where('is_active', true)->exists(), 409, 'Delete this account\'s rental shop before deleting the account.');
            // Reservations reference quotes with RESTRICT, so remove them first.
            $user->reservations()->delete();
            $user->quotes()->delete();
            $user->tokens()->delete();
            $user->delete();
        });
        if ($user->avatar_path !== null) {
            Storage::disk('public')->delete($user->avatar_path);
        }

        return response()->json(['success' => true]);
    }
}
