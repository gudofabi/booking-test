<?php

namespace App\Actions\Api\Auth;

use Illuminate\Http\Request;

class LogoutCurrentUserAction
{
    public static function handle(Request $request): void
    {
        $request->user()->currentAccessToken()?->delete();
    }
}
