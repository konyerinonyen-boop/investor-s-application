<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class VerifyEmailController extends Controller
{
    /**
     * Verify the user's email address and redirect
     * the browser to the frontend.
     */
    public function __invoke(
        Request $request,
        $id,
        string $hash
    ): RedirectResponse {
        $user = User::find($id);

        if (! $user) {
            return $this->redirectToFrontend('user_not_found');
        }

        // Confirm the hash belongs to this user's email.
        if (! hash_equals(
            sha1($user->getEmailForVerification()),
            $hash
        )) {
            return $this->redirectToFrontend('invalid_link');
        }

        // If already verified, do not verify again.
        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        return $this->redirectToFrontend('success');
    }

    /**
     * Redirect the browser to the frontend verification page.
     */
    private function redirectToFrontend(
        string $status
    ): RedirectResponse {
        $destination = config(
            'services.frontend_email_verification_url'
        );

        $separator = str_contains($destination, '?')
            ? '&'
            : '?';

        return redirect()->away(
            $destination
            . $separator
            . http_build_query([
                'status' => $status,
            ])
        );
    }
}
