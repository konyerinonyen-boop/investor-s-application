<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\InvestmentAgreementRequest;
use App\Models\InvestmentAgreement;
use App\Models\InvestmentAgreementSignature;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InvestmentAgreementController extends Controller
{
    public function showEquityRound(Request $request, int $roundId)
    {
        $agreement = InvestmentAgreement::activeFor(
            'equity_round',
            $roundId
        )->first();

        if (! $agreement) {
            return response()->json([
                'success' => false,
                'message' => 'No active agreement exists for this equity round.',
            ], 404);
        }

        $signature = InvestmentAgreementSignature::query()
            ->where('investment_agreement_id', $agreement->id)
            ->where('user_id', $request->user()->id)
            ->first();

        return response()->json([
            'success' => true,
            'data' => [
                'agreement' => [
                    'id' => $agreement->id,
                    'instrument_type' => $agreement->instrument_type,
                    'instrument_id' => $agreement->instrument_id,
                    'version' => $agreement->version,
                    'title' => $agreement->title,
                    'body' => $agreement->body,
                    'content_hash' => $agreement->content_hash,
                ],
                'already_signed' => (bool) $signature,
                'signature_id' => $signature?->id,
            ],
        ]);
    }

    public function sign(InvestmentAgreementRequest $request)
    {
        $data = $request->validated();
        $agreement = InvestmentAgreement::query()
            ->whereKey($data['agreement_id'])
            ->where('is_active', true)
            ->firstOrFail();

        // One signature per user per agreement version.
        $existing = InvestmentAgreementSignature::query()
            ->where('investment_agreement_id', $agreement->id)
            ->where('user_id', $request->user()->id)
            ->first();

        if ($existing) {
            return response()->json([
                'success' => true,
                'message' => 'You have already signed this agreement.',
                'data' => [
                    'signature_id' => $existing->id,
                ],
            ]);
        }

        $prefix = 'data:image/png;base64,';

        if (! Str::startsWith(
            $data['signature_png'],
            $prefix
        )) {
            throw ValidationException::withMessages([
                'signature_png' => 'Signature must be a PNG image.',
            ]);
        }

        $encoded = substr(
            $data['signature_png'],
            strlen($prefix)
        );

        $binary = base64_decode($encoded, true);

        if (
            $binary === false ||
            strlen($binary) < 100 ||
            strlen($binary) > 1024 * 1024 ||
            ! str_starts_with(
                $binary,
                "\x89PNG\r\n\x1a\n"
            )
        ) {
            throw ValidationException::withMessages([
                'signature_png' => 'The PNG signature is invalid or too large.',
            ]);
        }

        // Laravel's local disk is configured to use storage/app/private.
        $directory = 'investment-signatures/'
            . $request->user()->id;

        $path = $directory . '/' . Str::uuid() . '.png';

        if (! Storage::disk('local')->put($path, $binary)) {
            abort(500, 'Could not save the signature image.');
        }

        try {
            $signature = InvestmentAgreementSignature::create([
                'investment_agreement_id' => $agreement->id,
                'user_id' => $request->user()->id,
                'signed_name' => trim($data['signed_name']),
                'signature_path' => $path,
                'agreement_hash' => $agreement->content_hash,
                'signed_at' => now(),
                'ip_address' => $request->ip(),
                'user_agent' => substr(
                    (string) $request->userAgent(),
                    0,
                    2000
                ),
            ]);
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        return response()->json([
            'success' => true,
            'message' => 'Agreement signed successfully.',
            'data' => [
                'signature_id' => $signature->id,
            ],
        ], 201);
    }
}
