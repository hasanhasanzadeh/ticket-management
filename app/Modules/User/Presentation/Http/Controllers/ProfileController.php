<?php

namespace App\Modules\User\Presentation\Http\Controllers;

use App\Modules\User\Presentation\Http\Requests\UpdateProfileRequest;
use App\Modules\User\Presentation\Http\Resources\UserResource;
use App\Support\Http\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ProfileController
{
    public function show(Request $request): JsonResponse
    {
        Gate::authorize('viewProfile', $request->user());

        return ApiResponse::success(new UserResource($request->user()));
    }

    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        Gate::authorize('updateProfile', $user);

        $user->fill($request->safe()->only(['name', 'email']));
        $user->save();

        return ApiResponse::success(new UserResource($user), 'Profile updated successfully.');
    }
}
