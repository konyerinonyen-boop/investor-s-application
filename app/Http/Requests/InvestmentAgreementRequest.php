<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class InvestmentAgreementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null
            && $this->user()->kyc_status === 'verified';
    }

    public function rules(): array
    {
        return [
            'agreement_id' => ['required', 'integer', 'exists:investment_agreements,id'],
            'signed_name' => ['required', 'string', 'min:3', 'max:160'],
            'signature_png' => ['required', 'string', 'max:1500000'],
            'accepted' => ['required', 'accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'accepted.accepted' => 'You must confirm that you have read and accepted the agreement.',
        ];
    }
}
