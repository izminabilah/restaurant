<?php

namespace App\Services;

use App\Models\User;
use PragmaRX\Google2FA\Google2FA;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class TwoFactorService
{
    private Google2FA $google2fa;

    public function __construct()
    {
        $this->google2fa = new Google2FA();
    }

    public function generateSecret(User $user): array
    {
        $secret = $this->google2fa->generateSecretKey();
        $user->update(['google2fa_secret' => encrypt($secret)]);

        $otpAuthUrl = $this->google2fa->getQRCodeUrl(
            config('app.name'),
            $user->email,
            $secret
        );

        $renderer = new ImageRenderer(
            new RendererStyle(200),
            new SvgImageBackEnd()
        );
        $writer   = new Writer($renderer);
        $qrCode   = base64_encode($writer->writeString($otpAuthUrl));

        return [
            'secret'      => $secret,
            'qr_code_url' => 'data:image/svg+xml;base64,' . $qrCode,
        ];
    }

    public function verify(User $user, string $code): bool
    {
        $secret = decrypt($user->google2fa_secret);
        return $this->google2fa->verifyKey($secret, $code);
    }
}
