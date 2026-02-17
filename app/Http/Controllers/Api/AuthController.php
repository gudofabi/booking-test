<?php

namespace App\Http\Controllers\Api;

use App\Actions\Api\Auth\GetAuthenticatedUserAction;
use App\Actions\Api\Auth\LogoutCurrentUserAction;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function logout(Request $request): JsonResponse
    {
        LogoutCurrentUserAction::handle($request);

        return $this->successResponse(null, 'Logout successful.');
    }

    public function me(Request $request): JsonResponse
    {
        return $this->successResponse(GetAuthenticatedUserAction::handle($request), 'Authenticated user profile fetched.');
    }
}
