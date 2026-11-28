<?php

namespace App\Services;

use App\Models\User;
use App\OtpActions\PasswordResetAction;
use App\Repositories\UserRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use InvalidArgumentException;
use Jtargosz\ActionOtp\Facades\ActionOtp;
use Jtargosz\ActionOtp\Support\OtpStatus;
use Illuminate\Support\Facades\Cache;
class AuthService
{
    public function __construct(protected UserRepository $userRepository)
    {
    }

    public function register(array $data): array
    {
     $user = DB::transaction(function () use ($data) {
        $user = $this->userRepository->create([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'kyc_status' => 'not_started',
            'status' => 'active',
            'country' => $data['country'] ?? null,
            'account_type' => $data['account_type'] ?? 'individual',
            'phone' => $data['phone'],        
        ]);

     $user->sendEmailVerificationNotification();
        
     return $user;
        });
        return [
            'user' => $user->fresh()->load('roles'),
            'token' => $user->createToken('investor')->plainTextToken,
            'email_verified' => $user->hasVerifiedEmail(),
        ];
    }

    public function login(string $email, string $password): User
    {
        $user = $this->userRepository->findByEmail($email);

        if (! $user || ! Hash::check($password, $user->password)) {
            throw new InvalidArgumentException('Invalid credentials.');
        }

        return $user;
    }

public function forgotPassword(string $email): ?string
{
    $email = strtolower(trim($email));

    $user = $this->userRepository->findByEmail($email);

    if (! $user) {
        return null;
    }

    $result = ActionOtp::to($email)
        ->for('password-reset')
        ->send(
            new PasswordResetAction($email),
            Notification::route('mail', $email)
        );

    return $result->challenge;
}

public function verifyPasswordResetOtp(
    string $email,
    string $code,
    string $challenge
) {
    $email = strtolower(trim($email));

    return ActionOtp::to($email)
        ->for('password-reset')
        ->withChallenge($challenge)
        ->verify($code);
}

public function resetPassword(
    string $email,
    string $resetToken,
    string $password
): bool {
    $email = strtolower(trim($email));

    $cacheKey = 'password-reset-grant:' . hash('sha256', $resetToken);

    $grantEmail = Cache::get($cacheKey);

    if (! $grantEmail || ! hash_equals($grantEmail, $email)) {
        return false;
    }

    $user = $this->userRepository->findByEmail($email);

    if (! $user) {
        Cache::forget($cacheKey);

        return false;
    }

    $user->update([
        'password' => Hash::make($password),
    ]);

    // A reset grant can be used only once.
    Cache::forget($cacheKey);

    // Revoke existing login tokens after a password reset.
    $user->tokens()->delete();

    return true;
}

}

// $result = ActionOtp::to('080natty@gmail.com')->for('password-reset')->send(new \App\OtpActions\PasswordResetAction('080natty@gmail.com','080Natty'),Notification::route('mail', '080natty@gmail.com'));

// $identifierHash = \Jtargosz\ActionOtp\Support\Keys::hash('080natty@gmail.com');
// $challengeHash = \Jtargosz\ActionOtp\Support\Keys::hash($challenge);
// $key = \Jtargosz\ActionOtp\Support\Keys::record(
//     $identifierHash,
//     $challengeHash
// );

// ActionOtp::to('080natty@gmail.com')->for('password-reset')->withChallenge('yWsiYFYLnk9XmOlQi37J9fisIAB7T1Adrzat33a4')->verify('051133');