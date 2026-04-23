<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\TwoFactorService;
use Illuminate\Http\Request;
use Tymon\JWTAuth\Facades\JWTAuth;

class TwoFactorController extends Controller
{
    public function __construct(private TwoFactorService $twoFactorService) {}

    public function setup(Request $request)
    {
        $user   = auth()->user();
        $result = $this->twoFactorService->generateSecret($user);

        return response()->json([
            'qr_code_url' => $result['qr_code_url'],
            'secret'      => $result['secret'],
        ]);
    }

    public function enable(Request $request)
    {
        $request->validate(['code' => 'required|string']);
        $user = auth()->user();

        if (!$this->twoFactorService->verify($user, $request->code)) {
            return response()->json(['error' => 'Invalid 2FA code'], 422);
        }

        $user->update(['two_factor_enabled' => true]);
        return response()->json(['message' => '2FA enabled successfully']);
    }

    public function verify(Request $request)
    {
        $request->validate([
            'temp_token' => 'required',
            'code'       => 'required|string',
        ]);

        try {
            $user = JWTAuth::setToken($request->temp_token)->toUser();
        } catch (\Exception $e) {
            return response()->json(['error' => 'Invalid token'], 401);
        }

        if (!$this->twoFactorService->verify($user, $request->code)) {
            return response()->json(['error' => 'Invalid 2FA code'], 422);
        }

        $newToken = JWTAuth::fromUser($user);
        return response()->json(['token' => $newToken]);
    }

    public function disable(Request $request)
    {
        $request->validate(['code' => 'required|string']);
        $user = auth()->user();

        if (!$this->twoFactorService->verify($user, $request->code)) {
            return response()->json(['error' => 'Invalid 2FA code'], 422);
        }

        $user->update(['two_factor_enabled' => false, 'google2fa_secret' => null]);
        return response()->json(['message' => '2FA disabled']);
    }
}
