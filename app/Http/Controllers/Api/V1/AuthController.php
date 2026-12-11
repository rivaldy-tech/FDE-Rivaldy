<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ApiProblem;
use App\Http\ApiResponse;
use App\Http\Resources\ProfileResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Timebox;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController
{
    public function login(Request $request, Timebox $timebox): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email:rfc', 'max:255'],
            'password' => ['required', 'string', 'max:72'],
            'mode' => ['sometimes', 'in:token,session'],
            'device_name' => ['sometimes', 'string', 'max:100'],
            'remember' => ['sometimes', 'boolean'],
        ]);
        $mode = $data['mode'] ?? 'token';

        if ($mode === 'session' && ! $request->hasSession()) {
            throw new ApiProblem(422, 'SESSION_REQUIRED', 'Session login requires a trusted origin and CSRF token.');
        }

        $user = $timebox->call(function (Timebox $box) use ($data): ?User {
            $user = User::query()->where('email_normalized', User::normalizeEmail($data['email']))->first();

            if ($user && Hash::check($data['password'], $user->password) && $user->is_active) {
                $box->returnEarly();

                return $user;
            }

            return null;
        }, 300000);

        if (! $user) {
            Log::notice('auth.login_failed', ['ip' => $request->ip()]);
            throw new ApiProblem(401, 'INVALID_CREDENTIALS', 'The email or password is incorrect.');
        }

        if (Hash::needsRehash($user->password)) {
            $user->password = $data['password'];
        }

        $user->last_login_at = now();
        $user->save();
        $request->setUserResolver(fn () => $user);
        $result = ['user' => (new ProfileResource($user))->resolve($request)];

        if ($mode === 'session') {
            Auth::guard('web')->login($user, (bool) ($data['remember'] ?? false));
            $request->session()->regenerate();
        } else {
            $expires = now()->addDay();
            $result['token'] = $user->createToken($data['device_name'] ?? 'bmp-api', ['*'], $expires)->plainTextToken;
            $result['token_type'] = 'Bearer';
            $result['expires_at'] = $expires->toISOString();
        }

        return ApiResponse::data($result);
    }

    public function me(Request $request): JsonResponse
    {
        return ApiResponse::data((new ProfileResource($request->user()))->resolve($request));
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        } elseif ($request->hasSession()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return ApiResponse::data();
    }
}
