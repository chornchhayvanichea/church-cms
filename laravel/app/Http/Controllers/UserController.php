<?php

namespace App\Http\Controllers;

use App\Http\Requests\User\UserStoreRequest;
use App\Http\Requests\User\UserUpdateRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class UserController extends Controller
{
    private const USER_AVATAR = 'User/avatar';

    public function index(): AnonymousResourceCollection
    {
        $perPage = min((int) request()->get('per_page', 15), 100);

        $users = QueryBuilder::for(User::class)
            ->with('roles')
            ->allowedFilters([
                AllowedFilter::partial('name'),
                AllowedFilter::partial('email'),
                AllowedFilter::callback('role', function ($query, $value) {
                    $query->whereHas('roles', fn ($q) => $q->where('name', $value));
                }),
            ])
            ->defaultSort('-created_at')
            ->paginate($perPage);

        return UserResource::collection($users);
    }

    public function show(User $user): UserResource
    {
        return new UserResource($user);
    }

    public function store(UserStoreRequest $request): UserResource
    {
        $validated = $request->validated();
        $role = $validated['role'];
        $avatarUrl = $validated['avatar_url'] ?? null;
        unset($validated['role'], $validated['avatar'], $validated['avatar_url']);

        abort_if($role === 'dev' && ! $request->user()->hasRole('dev'), 403, 'Only a dev can create dev accounts.');

        $user = User::create($validated);
        $user->assignRole($role);

        if ($request->hasFile('avatar')) {
            $user->addMediaFromRequest('avatar')
                ->toMediaCollection(self::USER_AVATAR);
        } elseif ($avatarUrl !== null) {
            $user->update(['avatar' => $avatarUrl]);
        }

        return new UserResource($user);
    }

    public function update(UserUpdateRequest $request, User $user): UserResource
    {
        $actor = $request->user();
        abort_unless($user->canBeManagedBy($actor), 403, 'You cannot modify this user.');

        $validated = $request->validated();
        $avatarUrl = $validated['avatar_url'] ?? null;
        $role = $validated['role'] ?? null;
        unset($validated['role'], $validated['avatar'], $validated['avatar_url']);

        abort_if($role === 'dev' && ! $actor->hasRole('dev'), 403, 'Only a dev can assign the dev role.');
        abort_if($role !== null && $user->id === $actor->id && $role !== $user->role, 403, 'You cannot change your own role.');

        if ($role !== null) {
            $user->syncRoles([$role]);
        }

        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        if ($request->hasFile('avatar')) {
            $user->releaseAvatarMedia();
            $user->addMediaFromRequest('avatar')
                ->toMediaCollection(self::USER_AVATAR);
            $validated['avatar'] = null;
        } elseif ($request->boolean('remove_avatar')) {
            $user->releaseAvatarMedia();
            $validated['avatar'] = null;
        } elseif ($avatarUrl !== null) {
            // resubmitting the current media URL must not delete that file
            if ($avatarUrl === $user->getFirstMediaUrl(self::USER_AVATAR)) {
                $validated['avatar'] = null;
            } else {
                $user->releaseAvatarMedia();
                $validated['avatar'] = $avatarUrl;
            }
        }

        $user->update($validated);

        return new UserResource($user);
    }

    public function destroy(User $user): JsonResponse
    {
        $actor = auth()->user();
        abort_unless($actor->hasAnyRole(['admin', 'dev']), 403, 'Unauthorized.');
        abort_if($user->id === $actor->id, 403, 'You cannot delete your own account.');
        abort_unless($user->canBeManagedBy($actor), 403, 'You cannot delete this user.');
        $user->clearMediaCollection(self::USER_AVATAR);
        $user->delete();

        return response()->json(['message' => 'User has been deleted']);
    }
}
