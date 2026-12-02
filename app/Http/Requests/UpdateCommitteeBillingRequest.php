<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class UpdateCommitteeBillingRequest extends StoreCommitteeBillingRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'status' => ['required', Rule::in(['active', 'nonaktif'])],
        ];
    }
}
