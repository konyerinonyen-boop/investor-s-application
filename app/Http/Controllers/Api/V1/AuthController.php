<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Services\AuthService;
use Illuminate\Http\Request;

class AuthController
{
    public function __construct(protected AuthService $authService)
    {
    }

    public function register(RegisterRequest $request)
    {
        $payload = $this->authService->register($request->validated());

        return response()->json([
            'success' => true,
            'message' =>
                'Registration successful..You have to verify your email ',

            'data' => [
                'user' => $payload['user']->load('roles'),
                'email_verified' => $payload['email_verified'],
                'token' => $payload['token'],
            ],
        ], 201);
    }

    public function login(LoginRequest $request)
    {
        try {
            $user = $this->authService->login($request->email, $request->password);
            $token = $user->createToken('investor')->plainTextToken;

            return response()->json([
                'success' => true,
                'message' => 'Signed in successfully.',
                'data' => [
                    'user' => $user->load('roles'),
                    'token' => $token,
                ],
            ]);
        } catch (\InvalidArgumentException $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 401);
        }
    }

    public function me(Request $request)
    {
        return response()->json([
            'success' => true,
            'data' => $request->user()->load('roles', 'kycProfile'),
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->tokens()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Signed out successfully.',
        ]);
    }


public function forgotPassword(Request $request)
{
    $data = $request->validate([
        'email' => ['required', 'email'],
    ]);

    try {
        $challenge = $this->authService->forgotPassword($data['email']);

        return response()->json([
            'success' => true,
            'message' => 'If an account exists with this email, a password reset code has been sent.',
            'data' => [
                'challenge' => $challenge,
            ],
        ]);
    } catch (\Throwable $e) {
        report($e);

        return response()->json([
            'success' => false,
            'message' => 'Unable to process the password reset request.',
        ], 500);
    }
}

public function verifyPasswordResetOtp(Request $request)
{
    $data = $request->validate([
        'email' => ['required', 'email'],
        'code' => ['required', 'string'],
        'challenge' => ['required', 'string'],
    ]);

    try {
        $result = $this->authService->verifyPasswordResetOtp(
            $data['email'],
            $data['code'],
            $data['challenge']
        );

        if (! $result->ok()) {
            $statusCode = $result->status === \Jtargosz\ActionOtp\Support\OtpStatus::Throttled
                ? 429
                : 422;

            return response()->json([
                'success' => false,
                'message' => $result->message,
            ], $statusCode);
        }

        return response()->json([
            'success' => true,
            'message' => 'OTP verified. You can now reset your password.',
            'data' => [
                'reset_token' => $result->payload,
                'expires_in' => 600,
            ],
        ]);
    } catch (\Throwable $e) {
        report($e);

        return response()->json([
            'success' => false,
            'message' => 'Unable to verify the password reset code.',
        ], 422);
    }
}

public function resetPassword(Request $request)
{
    $data = $request->validate([
        'email' => ['required', 'email'],
        'reset_token' => ['required', 'string'],
        'password' => ['required', 'string', 'min:8', 'confirmed'],
    ]);

    try {
        $reset = $this->authService->resetPassword(
            $data['email'],
            $data['reset_token'],
            $data['password']
        );

        if (! $reset) {
            return response()->json([
                'success' => false,
                'message' => 'The reset token is invalid or has expired.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Your password has been reset successfully. Please sign in again.',
        ]);
    } catch (\Throwable $e) {
        report($e);

        return response()->json([
            'success' => false,
            'message' => 'Unable to reset the password.',
        ], 500);
    }
}


}