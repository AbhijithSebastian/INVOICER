<?php

namespace App\Domains\Sales\Http\Resources\Concerns;

use Illuminate\Database\Eloquent\Model;

/**
 * Shared extended fields exposed by Invoice, Estimate, and RecurringInvoice
 * API resources for walk-in customers, payment/regularity metadata, signatory
 * overrides, and per-section template extras.
 */
trait ExtendedDocumentResourceFields
{
    /**
     * @return array<string, mixed>
     */
    protected function extendedDocumentFields(Model $document): array
    {
        return [
            'is_walk_in' => (bool) ($document->is_walk_in ?? false),
            'customer_name' => $document->customer_name,
            'customer_email' => $document->customer_email,
            'customer_phone' => $document->customer_phone,
            'customer_billing_address' => $document->customer_billing_address,
            'customer_tax_id' => $document->customer_tax_id,
            'payment_method' => $document->payment_method,
            'payment_terms' => $document->payment_terms,
            'regularity' => $document->regularity,
            'sender_pan_cin' => $document->sender_pan_cin,
            'document_label' => $document->document_label,
            'po_number' => $document->po_number,
            'upi_id' => $document->upi_id,
            'amount_in_words' => $document->amount_in_words,
            'signatory_name' => $document->signatory_name,
            'signatory_designation' => $document->signatory_designation,
            'validity_note' => $document->validity_note,
            'footer_registration' => $document->footer_registration,
            'section_extra_fields' => $document->section_extra_fields,
        ];
    }
}
