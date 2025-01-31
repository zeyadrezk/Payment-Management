<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Service\ApiResponse;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        if (! $token = auth('api')->attempt($request->validated())) {
            return ApiResponse::error('invalid_credentials', Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return ApiResponse::success([
            'token' => $token,
            'user' => UserResource::make(auth()->user()),
        ]);

    }

    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create($request->validated());
        $token = JWTAuth::fromUser($user);

        return ApiResponse::success([
            'token' => $token,
            'user' => UserResource::make($user),
        ]);
    }

    public function logout(): JsonResponse
    {
        auth()->logout();

        return ApiResponse::success();
    }

    public function me(): JsonResponse
    {
        return ApiResponse::success(UserResource::make(auth()->user()));
    }
}
