<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    private const USER_AVATAR = 'User/avatar';

    public function login(LoginRequest $request): JsonResponse
    {
        // Hash::check instead of Auth::attempt: API routes have no session once
        // statefulApi() is gone, and attempt() persists to the session.
        $credentials = $request->validated();

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'message' => 'credentials provided invalid.',
            ]);
        }

        return response()->json([
            'message' => 'user has logged in successfully!',
            'success' => true,
            // Stamp expires_at explicitly so pruning has a column to act on;
            // sanctum.expiration bounds auth even if this were ever null.
            'token' => $user->createToken('spa', ['*'], now()->addMinutes((int) config('sanctum.expiration')))->plainTextToken,
        ]);
    }

    public function user(Request $request): UserResource
    {
        return new UserResource($request->user(), 'full');
    }

    public function logout(Request $request): JsonResponse
    {
        // Revoke only the token used for this request; other devices stay logged in.
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'user has logged out successfully!',
        ]);
    }
}
