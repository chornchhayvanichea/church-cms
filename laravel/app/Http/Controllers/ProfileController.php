<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    private const USER_AVATAR = 'User/avatar';

    public function update(Request $request): UserResource
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', "unique:users,email,{$user->id}"],
            'password' => ['sometimes', 'nullable', 'string', 'min:8'],
            'avatar' => ['nullable', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120', 'sometimes'],
            'avatar_url' => ['nullable', 'url'],
        ]);

        $avatarUrl = $validated['avatar_url'] ?? null;
        unset($validated['avatar'], $validated['avatar_url']);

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
}
