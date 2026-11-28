<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use InvalidArgumentException;

class InvestmentAgreementRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();
           if ($user->kyc_status !== 'verified') {
            throw new InvalidArgumentException(
                'Complete KYC before making a transaction.'
            );
            
        }
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
               'agreement_id' => [
                'required',
                'integer',
                'exists:investment_agreements,id',
            ],
            'signed_name' => [
                'required',
                'string',
                'min:3',
                'max:160',
            ],
            'signature_png' => [
                'required',
                'string',
                'max:1500000',
            ],
            'accepted' => [
                'required',
                'accepted',
            ],
        ];
    }
}
