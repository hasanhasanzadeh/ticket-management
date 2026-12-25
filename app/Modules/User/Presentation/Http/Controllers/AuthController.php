<?php

namespace App\Modules\User\Presentation\Http\Controllers;

use App\Modules\User\Application\Actions\LoginUserAction;
use App\Modules\User\Application\Actions\RegisterUserAction;
use App\Modules\User\Application\DTOs\RegisterUserData;
use App\Modules\User\Presentation\Http\Requests\LoginRequest;
use App\Modules\User\Presentation\Http\Requests\RegisterRequest;
use App\Modules\User\Presentation\Http\Resources\UserResource;
use App\Support\Http\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController
{
    public function register(RegisterRequest $request, RegisterUserAction $register): JsonResponse
    {
        $user = $register->handle(new RegisterUserData(
            name: $request->validated('name'),
            email: $request->validated('email'),
            password: $request->validated('password'),
        ));

        $token = $user->createToken('api')->plainTextToken;

        return ApiResponse::created([
            'user' => (new UserResource($user))->resolve($request),
            'token' => $token,
        ], 'Registration completed successfully.');
    }

    public function login(LoginRequest $request, LoginUserAction $login): JsonResponse
    {
        $result = $login->handle(
            email: $request->validated('email'),
            password: $request->validated('password'),
            deviceName: $request->validated('device_name') ?? 'api',
        );

        return ApiResponse::success([
            'user' => (new UserResource($result['user']))->resolve($request),
            'token' => $result['token'],
        ], 'Login completed successfully.');
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return ApiResponse::success(message: 'Logout completed successfully.');
    }
}
