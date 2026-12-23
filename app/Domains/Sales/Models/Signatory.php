<?php

namespace App\Domains\Sales\Models;

/**
 * The active signatory (and optional seal) for one company, stored as company
 * metadata under storage/app/signatories_{company_id}.json.
 *
 * Every field except id/name/designation is a storage-relative path or null so
 * the controller can delete the matching file when a signatory is removed or
 * replaced.
 */
final class Signatory
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $designation,
        public readonly ?string $signature = null,
        public readonly ?string $seal = null,
        public readonly bool $enabled = true,
        public readonly bool $showSignature = true,
        public readonly bool $showSeal = false,
    ) {}

    /**
     * Read from the JSON array shape the controller writes.
     */
    public static function fromArray(array $row): self
    {
        return new self(
            id: (string) ($row['id'] ?? ''),
            name: (string) ($row['name'] ?? ''),
            designation: (string) ($row['designation'] ?? ''),
            signature: self::path($row['signature'] ?? $row['image_path'] ?? null),
            seal: self::path($row['seal'] ?? null),
            enabled: (bool) ($row['enabled'] ?? true),
            showSignature: (bool) ($row['show_signature'] ?? true),
            showSeal: (bool) ($row['show_seal'] ?? false),
        );
    }

    private static function path(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * Copy of this signatory with the display flags overridden for one invoice.
     */
    public function withDisplay(?bool $showSignature, ?bool $showSeal): self
    {
        return new self(
            id: $this->id,
            name: $this->name,
            designation: $this->designation,
            signature: $this->signature,
            seal: $this->seal,
            enabled: $this->enabled,
            showSignature: $showSignature ?? $this->showSignature,
            showSeal: $showSeal ?? $this->showSeal,
        );
    }

    /**
     * Shape written back to the JSON file.
     */
    public function toArray(): array
    {
        return array_filter([
            'id' => $this->id,
            'name' => $this->name,
            'designation' => $this->designation,
            'signature' => $this->signature,
            'seal' => $this->seal,
            'enabled' => $this->enabled,
            'show_signature' => $this->showSignature,
            'show_seal' => $this->showSeal,
        ], fn ($value) => $value !== null);
    }
}
