<?php

namespace App\Actions\Api\Auth;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;

class GetAuthenticatedUserAction
{
    public static function handle(Request $request): ?Authenticatable
    {
        return $request->user();
    }
}
