<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class UpdateCommitteeBillingRequest extends StoreCommitteeBillingRequest
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $billingItem = $this->route('billingItem');
        $payload = [
            '_billing_action' => 'edit',
            'billing_item_id' => $this->input('billing_item_id') ?: ($billingItem instanceof \App\Models\BillingItem ? $billingItem->id : $billingItem),
        ];
        $this->merge($payload);
        request()->merge($payload);
    }

    public function rules(): array
    {
        return [
            ...parent::rules(),
            'status' => ['required', Rule::in(['active', 'nonaktif'])],
        ];
    }
}
