<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider as TwoFactorAuthenticationProviderContract;

class TwoFactorAuthenticationProvider implements TwoFactorAuthenticationProviderContract
{
    /**
     * Determine if the user has two-factor authentication enabled.
     */
    public function isTwoFactorAuthenticationEnabled($user): bool
    {
        if (! $user instanceof User) {
            return false;
        }

        return ! is_null($user->two_factor_secret);
    }

    /**
     * Determine if the user is required to have two-factor authentication enabled.
     */
    public function isTwoFactorAuthenticationRequired($user): bool
    {
        if (! $user instanceof User) {
            return false;
        }

        // Force 2FA for admin users
        if (config('fortify.two_factor_authentication.force_admin')) {
            return $user->hasRole('admin') || $user->hasRole('super-admin');
        }

        return false;
    }

    /**
     * Get the two-factor authentication recovery codes for the user.
     */
    public function recoveryCodes($user): array
    {
        if (! $user instanceof User) {
            return [];
        }

        return $user->two_factor_recovery_codes ?? [];
    }

    /**
     * Generate a new two-factor authentication secret for the user.
     */
    public function generateSecret($user): string
    {
        if (! $user instanceof User) {
            throw new \InvalidArgumentException('User must be an instance of App\Models\User');
        }

        $secret = base64_encode(random_bytes(32));

        $user->forceFill([
            'two_factor_secret' => encrypt($secret),
            'two_factor_recovery_codes' => $this->generateRecoveryCodes(),
        ])->save();

        return $secret;
    }

    /**
     * Generate recovery codes for the user.
     */
    protected function generateRecoveryCodes(int $count = 8): array
    {
        $codes = [];

        for ($i = 0; $i < $count; $i++) {
            $codes[] = strtoupper(bin2hex(random_bytes(4)) . '-' . bin2hex(random_bytes(4)));
        }

        return encrypt($codes);
    }

    /**
     * Enable two-factor authentication for the user.
     */
    public function enable($user, string $code): bool
    {
        if (! $user instanceof User) {
            return false;
        }

        // Verify the provided TOTP code
        if (! $this->verifyCode($user, $code)) {
            return false;
        }

        // Two-factor is already enabled if secret exists
        if ($this->isTwoFactorAuthenticationEnabled($user)) {
            return true;
        }

        $user->forceFill([
            'two_factor_confirmed_at' => now(),
        ])->save();

        return true;
    }

    /**
     * Disable two-factor authentication for the user.
     */
    public function disable($user): bool
    {
        if (! $user instanceof User) {
            return false;
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        return true;
    }

    /**
     * Verify a two-factor authentication code for the user.
     */
    public function verifyCode($user, string $code): bool
    {
        if (! $user instanceof User || ! $this->isTwoFactorAuthenticationEnabled($user)) {
            return false;
        }

        $secret = decrypt($user->two_factor_secret);

        // Verify TOTP code (allowing for 1 window drift)
        return $this->verifyTotp($secret, $code, 1);
    }

    /**
     * Verify a recovery code for the user.
     */
    public function verifyRecoveryCode($user, string $code): bool
    {
        if (! $user instanceof User || ! $this->isTwoFactorAuthenticationEnabled($user)) {
            return false;
        }

        $recoveryCodes = decrypt($user->two_factor_recovery_codes ?? '[]');

        $normalizedCode = strtoupper(str_replace('-', '', $code));

        foreach ($recoveryCodes as $index => $recoveryCode) {
            $normalizedRecoveryCode = strtoupper(str_replace('-', '', $recoveryCode));

            if (hash_equals($normalizedRecoveryCode, $normalizedCode)) {
                // Remove the used recovery code
                unset($recoveryCodes[$index]);
                $user->forceFill([
                    'two_factor_recovery_codes' => encrypt(array_values($recoveryCodes)),
                ])->save();

                return true;
            }
        }

        return false;
    }

    /**
     * Verify a TOTP code against a secret.
     */
    protected function verifyTotp(string $secret, string $code, int $window = 1): bool
    {
        $timeSlice = floor(time() / 30);

        for ($i = -$window; $i <= $window; $i++) {
            $calculatedCode = $this->calculateTotp($secret, $timeSlice + $i);

            if (hash_equals($calculatedCode, $code)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Calculate a TOTP code for a given secret and time slice.
     */
    protected function calculateTotp(string $secret, int $timeSlice): string
    {
        $time = pack('N*', 0) . pack('N*', $timeSlice);
        $hash = hash_hmac('sha1', $time, base64_decode($secret), true);
        $offset = ord(substr($hash, -1)) & 0x0F;
        $truncatedHash = substr($hash, $offset, 4);
        $code = unpack('N', $truncatedHash)[1] & 0x7FFFFFFF;
        $code = $code % 1000000;

        return str_pad((string) $code, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Get the QR code URL for the user's two-factor authentication.
     */
    public function getQrCodeUrl($user): string
    {
        if (! $user instanceof User || ! $this->isTwoFactorAuthenticationEnabled($user)) {
            return '';
        }

        $secret = decrypt($user->two_factor_secret);
        $label = urlencode(config('app.name') . ':' . $user->email);

        return "otpauth://totp/{$label}?secret={$secret}&issuer=" . urlencode(config('app.name')) . '&algorithm=SHA1&digits=6&period=30';
    }

    /**
     * Get the SVG QR code for the user's two-factor authentication.
     */
    public function getQrCodeSvg($user): string
    {
        $url = $this->getQrCodeUrl($user);

        // Simple SVG QR code placeholder - in production use a proper QR code library
        return '<svg xmlns="http://www.w3.org/2000/svg" width="200" height="200" viewBox="0 0 200 200">
            <rect width="200" height="200" fill="white"/>
            <text x="100" y="100" font-family="monospace" font-size="12" text-anchor="middle" dominant-baseline="middle" fill="black">
                QR Code for 2FA
            </text>
        </svg>';
    }
}