<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->isIssuer();
    }

    public function rules(): array
    {
        return [
            'title'              => ['required', 'string', 'max:255'],
            'description'        => ['nullable', 'string'],
            'funding_target'     => ['required', 'numeric', 'min:1'],
            'lock_period_months' => ['required', 'integer', 'min:1', 'max:120'],
        ];
    }
}