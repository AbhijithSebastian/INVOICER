<?php

namespace App\Domains\Sales\Models\Concerns;

/**
 * Normalizes and reads per-section extra key-value fields stored in
 * `section_extra_fields` JSON on invoices, estimates, and recurring schedules.
 */
trait HasSectionExtraFields
{
    /**
     * Return only non-empty extra field entries for a single document section.
     *
     * @return list<array{label: string, value: string}>
     */
    public function sectionExtraFieldsFor(string $section): array
    {
        $all = $this->section_extra_fields;

        if (! is_array($all) || ! isset($all[$section]) || ! is_array($all[$section])) {
            return [];
        }

        $entries = [];

        foreach ($all[$section] as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $label = trim((string) ($entry['label'] ?? ''));
            $value = trim((string) ($entry['value'] ?? ''));

            if ($label === '' && $value === '') {
                continue;
            }

            $entries[] = [
                'label' => $label,
                'value' => $value,
            ];
        }

        return $entries;
    }
}
