<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreInvestmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->isInvestor();
    }

    public function rules(): array
    {
        return [
            'amount' => [
                'required',
                'numeric',
                'min:0.00000001',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'amount.required' => 'Investment amount is required.',
            'amount.numeric'  => 'Investment amount must be a number.',
            'amount.min'      => 'Investment amount must be greater than zero.',
        ];
    }
}