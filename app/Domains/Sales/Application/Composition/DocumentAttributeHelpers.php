<?php

namespace App\Domains\Sales\Application\Composition;

use App\Domains\Accounts\Models\CompanySetting;
use App\Domains\Contacts\Models\Customer;
use Illuminate\Support\Arr;

/**
 * Shared sanitization and currency resolution for invoice, estimate, and
 * recurring invoice write payloads.
 */
final class DocumentAttributeHelpers
{
    /**
     * Non-column keys submitted by the SPA that must not pass into Eloquent fill/create.
     *
     * @var list<string>
     */
    private const NON_COLUMN_KEYS = [
        'items',
        'taxes',
        'customFields',
        'fields',
        'customer',
        'currency',
        'selectedCurrency',
        'selectedNote',
        'selectedFrequency',
        'tax_type_ids',
        'next_invoice_date',
    ];

    /**
     * Keys submitted for dispatch/mail flow that belong in validation/payload
     * return values (verified by DocumentPayloadTest) but not in DB tables.
     *
     * @var list<string>
     */
    private const ACTION_FLOW_KEYS = [
        'invoiceSend',
        'estimateSend',
        'subject',
        'body',
        'title',
    ];

    /**
     * Strip action/mail keys right before Eloquent persistence.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    public static function stripActionKeys(array $attributes): array
    {
        return Arr::except($attributes, self::ACTION_FLOW_KEYS);
    }

    /**
     * Allowed keys inside section_extra_fields.
     *
     * @var list<string>
     */
    private const ALLOWED_SECTION_KEYS = [
        'header_meta',
        'customer_details',
        'payments_regularity',
        'item_details',
        'totals_signatory',
        'terms_footer',
    ];

    /**
     * Resolve the currency id from the selected customer, the submitted
     * currency id (for walk-in documents), or the company's home currency.
     */
    public static function resolveCurrencyId(mixed $customerId, mixed $submittedCurrencyId, int|string|null $companyId): ?int
    {
        $customerCurrencyId = $customerId ? Customer::find($customerId)?->currency_id : null;

        if ($customerCurrencyId !== null) {
            return (int) $customerCurrencyId;
        }

        if ($submittedCurrencyId !== null && $submittedCurrencyId !== '') {
            return (int) $submittedCurrencyId;
        }

        $homeCurrency = CompanySetting::getSetting('currency', $companyId);

        return $homeCurrency !== null && $homeCurrency !== '' ? (int) $homeCurrency : null;
    }

    /**
     * Normalize tri-state signatory flags, walk-in customer fields, and strip
     * relation/UI keys before persistence.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function cleanInput(array $input): array
    {
        $cleaned = Arr::except($input, self::NON_COLUMN_KEYS);

        if (array_key_exists('is_walk_in', $input)) {
            $cleaned['is_walk_in'] = (bool) (self::nullableBool($input, 'is_walk_in') ?? false);
        } elseif (blank($input['customer_id'] ?? null) && filled($input['customer_name'] ?? null)) {
            $cleaned['is_walk_in'] = true;
        }

        if (! empty($cleaned['is_walk_in'])) {
            $cleaned['customer_id'] = null;
        }

        if (array_key_exists('signatory_id', $input)) {
            $cleaned['signatory_id'] = filled($input['signatory_id']) ? (string) $input['signatory_id'] : null;
        }

        foreach (['show_signature', 'show_seal'] as $flag) {
            if (array_key_exists($flag, $input)) {
                $cleaned[$flag] = self::nullableBool($input, $flag);
            }
        }

        if (array_key_exists('section_extra_fields', $input)) {
            $cleaned['section_extra_fields'] = self::normalizeSectionExtraFields($input['section_extra_fields']);
        }

        return $cleaned;
    }

    /**
     * Strip empty key/value entries and unknown section names.
     *
     * @return array<string, list<array{label: string, value: string}>>|null
     */
    public static function normalizeSectionExtraFields(mixed $raw): ?array
    {
        if (! is_array($raw)) {
            return null;
        }

        $normalized = [];

        foreach (self::ALLOWED_SECTION_KEYS as $section) {
            if (! isset($raw[$section]) || ! is_array($raw[$section])) {
                continue;
            }

            $rows = [];
            foreach ($raw[$section] as $entry) {
                if (! is_array($entry)) {
                    continue;
                }

                $label = trim((string) ($entry['label'] ?? ''));
                $value = trim((string) ($entry['value'] ?? ''));

                if ($label === '' && $value === '') {
                    continue;
                }

                $rows[] = [
                    'label' => $label,
                    'value' => $value,
                ];
            }

            if ($rows !== []) {
                $normalized[$section] = $rows;
            }
        }

        return $normalized !== [] ? $normalized : null;
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public static function nullableBool(array $input, string $key): ?bool
    {
        if (! array_key_exists($key, $input) || $input[$key] === null || $input[$key] === '') {
            return null;
        }

        return filter_var($input[$key], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
    }
}
