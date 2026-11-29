<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InvestmentAgreementSignature;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class PrintSignedAgreementController extends Controller
{
    public function __invoke(
        Request $request,
        InvestmentAgreementSignature $signature
    ): Response {
        Gate::authorize('view documents');

        $signature->loadMissing([
            'user',
            'agreement',
        ]);

        abort_unless($signature->agreement, 404);

        // Signature files must remain inside the investor's private folder.
        $expectedDirectory = 'investment-signatures/'
            . $signature->user_id . '/';

        abort_unless(
            str_starts_with(
                $signature->signature_path,
                $expectedDirectory
            ),
            404
        );

        $disk = Storage::disk('local');

        abort_unless(
            $disk->exists($signature->signature_path),
            404,
            'The original signature image could not be found.'
        );

        $mime = $disk->mimeType($signature->signature_path);

        abort_unless($mime === 'image/png', 404);

        $signatureImage = base64_encode(
            $disk->get($signature->signature_path)
        );

        $agreement = $signature->agreement;

        $hashMatches = filled($signature->agreement_hash)
            && filled($agreement->content_hash)
            && hash_equals(
                (string) $signature->agreement_hash,
                (string) $agreement->content_hash
            );

            $safeAgreementHtml = strip_tags(
    $agreement->body ?? '',
    '<p><br><strong><b><em><i><u><h1><h2><h3><h4><ul><ol><li><blockquote><table><thead><tbody><tr><th><td><hr>'
);
        return response()->view(
            'admin.signed-agreements.print',
            [
                'signature' => $signature,
                'agreement' => $agreement,
                'signatureImage' => $signatureImage,
                'hashMatches' => $hashMatches,
                'safeAgreementHtml' => $safeAgreementHtml,
            ]
        );
    }
}
