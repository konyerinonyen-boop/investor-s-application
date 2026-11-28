<?php

namespace App\OtpActions;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Jtargosz\ActionOtp\Contracts\VerifiableAction;

class PasswordResetAction implements VerifiableAction
{
    public function __construct(public string $email)
    {
    }

    public function handle(): mixed
    {
        // Ensure the account still exists.
        User::where('email', $this->email)->firstOrFail();

        // Create a random, short-lived reset token.
        $resetToken = Str::random(64);

        // Store only a hash of the token, never the raw token.
        Cache::put(
            'password-reset-grant:' . hash('sha256', $resetToken),
            $this->email,
            now()->addMinutes(10)
        );

        // The raw token is returned to the verified user only.
        return $resetToken;
    }
}
