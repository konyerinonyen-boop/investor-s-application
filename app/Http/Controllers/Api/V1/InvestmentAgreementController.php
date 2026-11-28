<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\InvestmentAgreementRequest;
use App\Models\InvestmentAgreement;
use App\Models\InvestmentAgreementSignature;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InvestmentAgreementController extends Controller
{
    public function showEquityRound(Request $request, int $roundId)
    {
        $agreement = InvestmentAgreement::activeFor('equity_round', $roundId)->first();

        if (! $agreement) {
            return response()->json([
                'success' => false,
                'message' => 'No active agreement exists for this equity round.',
            ], 404);
        }

        $actualHash = hash('sha256', $agreement->body);
        if (! hash_equals((string) $agreement->content_hash, $actualHash)) {
            return response()->json([
                'success' => false,
                'message' => 'The agreement content hash is invalid. Please contact support.',
            ], 409);
        }

        $signature = InvestmentAgreementSignature::query()
            ->where('investment_agreement_id', $agreement->id)
            ->where('user_id', $request->user()->id)
            ->first();

        $signedAndValid = $signature
            && hash_equals((string) $signature->agreement_hash, $actualHash);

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
                    'content_hash' => $actualHash,
                ],
                'already_signed' => (bool) $signedAndValid,
                'signature_id' => $signedAndValid ? $signature->id : null,
            ],
        ]);
    }

    public function sign(InvestmentAgreementRequest $request)
    {
        $data = $request->validated();

        $agreement = InvestmentAgreement::query()
            ->whereKey($data['agreement_id'])
            ->where('instrument_type', 'equity_round')
            ->where('is_active', true)
            ->firstOrFail();

        $actualHash = hash('sha256', $agreement->body);
        if (! hash_equals((string) $agreement->content_hash, $actualHash)) {
            return response()->json([
                'success' => false,
                'message' => 'Agreement content hash verification failed.',
            ], 409);
        }

        $prefix = 'data:image/png;base64,';
        if (! Str::startsWith($data['signature_png'], $prefix)) {
            throw ValidationException::withMessages([
                'signature_png' => 'Signature must be a PNG image.',
            ]);
        }

        $binary = base64_decode(substr($data['signature_png'], strlen($prefix)), true);
        if (
            $binary === false || strlen($binary) < 100 || strlen($binary) > 1024 * 1024
            || ! str_starts_with($binary, "\x89PNG\r\n\x1a\n")
        ) {
            throw ValidationException::withMessages([
                'signature_png' => 'The PNG signature is invalid or too large.',
            ]);
        }

        $userId = (int) $request->user()->id;
        $directory = 'investment-signatures/' . $userId;
        $path = $directory . '/' . Str::uuid() . '.png';

        if (! Storage::disk('local')->put($path, $binary)) {
            abort(500, 'Could not save the signature image.');
        }

        try {
            $signature = DB::transaction(function () use ($agreement, $actualHash, $data, $request, $userId, $path) {
                $lockedAgreement = InvestmentAgreement::query()->whereKey($agreement->id)
                    ->lockForUpdate()->firstOrFail();

                if (! $lockedAgreement->is_active
                    || ! hash_equals((string) $lockedAgreement->content_hash, $actualHash)
                    || ! hash_equals(hash('sha256', $lockedAgreement->body), $actualHash)) {
                    throw ValidationException::withMessages([
                        'agreement_id' => 'This agreement changed or is no longer active. Reload it before signing.',
                    ]);
                }

                $existing = InvestmentAgreementSignature::query()
                    ->where('investment_agreement_id', $lockedAgreement->id)
                    ->where('user_id', $userId)
                    ->first();

                if ($existing) {
                    return $existing;
                }

                return InvestmentAgreementSignature::create([
                    'investment_agreement_id' => $lockedAgreement->id,
                    'user_id' => $userId,
                    'signed_name' => trim($data['signed_name']),
                    'signature_path' => $path,
                    'agreement_hash' => $actualHash,
                    'signed_at' => now(),
                    'ip_address' => $request->ip(),
                    'user_agent' => substr((string) $request->userAgent(), 0, 2000),
                ]);
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        return response()->json([
            'success' => true,
            'message' => 'Agreement signed successfully.',
            'data' => ['signature_id' => $signature->id],
        ], 201);
    }
}
