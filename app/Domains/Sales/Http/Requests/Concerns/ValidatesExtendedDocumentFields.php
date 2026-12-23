<?php

namespace App\Domains\Sales\Http\Requests\Concerns;

use App\Domains\Accounts\Models\CompanySetting;
use App\Domains\Contacts\Models\Customer;
use Illuminate\Validation\Rule;

/**
 * Shared validation rules and currency checks for walk-in customers,
 * payment/regularity metadata, signatory overrides, and optional template fields.
 */
trait ValidatesExtendedDocumentFields
{
    /**
     * @return array<string, mixed>
     */
    protected function extendedDocumentRules(): array
    {
        return [
            'is_walk_in' => ['nullable', 'boolean'],
            'currency_id' => ['nullable', 'integer', Rule::exists('currencies', 'id')],
            'customer_name' => [
                'nullable',
                'string',
                'max:255',
                Rule::requiredIf(fn () => $this->boolean('is_walk_in')),
            ],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:100'],
            'customer_billing_address' => ['nullable', 'string', 'max:1000'],
            'customer_tax_id' => ['nullable', 'string', 'max:100'],
            'payment_method' => ['nullable', 'string', 'max:100'],
            'payment_terms' => ['nullable', 'string', 'max:255'],
            'regularity' => ['nullable', 'string', 'max:100'],
            'sender_pan_cin' => ['nullable', 'string', 'max:100'],
            'document_label' => ['nullable', 'string', 'max:100'],
            'po_number' => ['nullable', 'string', 'max:255'],
            'reference_number' => ['nullable', 'string', 'max:255'],
            'upi_id' => ['nullable', 'string', 'max:255'],
            'amount_in_words' => ['nullable', 'string', 'max:500'],
            'signatory_id' => ['nullable', 'string', 'max:191'],
            'show_signature' => ['nullable', 'boolean'],
            'show_seal' => ['nullable', 'boolean'],
            'signatory_name' => ['nullable', 'string', 'max:255'],
            'signatory_designation' => ['nullable', 'string', 'max:255'],
            'validity_note' => ['nullable', 'string', 'max:1000'],
            'footer_registration' => ['nullable', 'string', 'max:255'],
            'section_extra_fields' => ['nullable', 'array'],
            'section_extra_fields.*' => ['nullable', 'array'],
            'section_extra_fields.*.*.label' => ['nullable', 'string', 'max:120'],
            'section_extra_fields.*.*.value' => ['nullable', 'string', 'max:500'],
            'items.*.hsn_sac' => ['nullable', 'string', 'max:64'],
        ];
    }

    protected function customerIdRequired(): bool
    {
        return ! $this->boolean('is_walk_in');
    }

    protected function isForeignCurrencySubmission(): bool
    {
        $homeCurrency = CompanySetting::getSetting('currency', $this->header('company'));
        $billed = $this->customer_id ? Customer::find($this->customer_id) : null;
        $currencyId = $billed?->currency_id ?? $this->currency_id;

        if (! $homeCurrency || ! $currencyId) {
            return false;
        }

        return (string) $currencyId !== (string) $homeCurrency;
    }
}
