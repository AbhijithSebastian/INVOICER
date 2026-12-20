<?php

namespace App\Domains\Sales\Application;

use App\Domains\Sales\Models\Signatory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class SignatoryService
{
    private const ALLOWED_EXTENSIONS = ['png', 'jpg', 'jpeg', 'webp', 'svg'];

    /**
     * @return array<int, Signatory>
     */
    public function all(string $companyId): array
    {
        $path = $this->metaPath($companyId);

        if (! File::exists($path)) {
            $path = storage_path('app/signatories.json');
        }

        if (! File::exists($path)) {
            return [];
        }

        $decoded = json_decode(File::get($path), true);

        if (! is_array($decoded)) {
            return [];
        }

        $items = [];

        foreach ($decoded as $row) {
            if (is_array($row)) {
                $items[] = Signatory::fromArray($row);
            }
        }

        return $items;
    }

    public function active(string $companyId): ?Signatory
    {
        foreach ($this->all($companyId) as $signatory) {
            if ($signatory->enabled) {
                return $signatory;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(
        string $companyId,
        array $attributes,
        ?UploadedFile $signature = null,
        ?UploadedFile $seal = null,
    ): Signatory {
        $entry = new Signatory(
            id: Str::uuid()->toString(),
            name: (string) $attributes['name'],
            designation: (string) ($attributes['designation'] ?? ''),
            signature: $signature ? $this->storeImage($signature, $companyId) : null,
            seal: $seal ? $this->storeImage($seal, $companyId) : null,
            enabled: (bool) ($attributes['enabled'] ?? true),
            showSignature: (bool) ($attributes['show_signature'] ?? true),
            showSeal: (bool) ($attributes['show_seal'] ?? false),
        );

        $items = $this->all($companyId);

        if ($entry->enabled) {
            $items = $this->disableOthers($items, null);
        }

        $items[] = $entry;
        $this->writeAll($companyId, $items);

        return $entry;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(
        string $companyId,
        string $id,
        array $attributes,
        ?UploadedFile $signature = null,
        ?UploadedFile $seal = null,
    ): ?Signatory {
        $items = $this->all($companyId);
        $index = null;

        foreach ($items as $i => $item) {
            if ($item->id === $id) {
                $index = $i;

                break;
            }
        }

        if ($index === null) {
            return null;
        }

        $target = $items[$index];
        $signaturePath = $target->signature;
        $sealPath = $target->seal;

        if ($signature !== null) {
            $this->deleteImage($signaturePath);
            $signaturePath = $this->storeImage($signature, $companyId);
        } elseif ((bool) ($attributes['remove_signature'] ?? false)) {
            $this->deleteImage($signaturePath);
            $signaturePath = null;
        }

        if ($seal !== null) {
            $this->deleteImage($sealPath);
            $sealPath = $this->storeImage($seal, $companyId);
        } elseif ((bool) ($attributes['remove_seal'] ?? false)) {
            $this->deleteImage($sealPath);
            $sealPath = null;
        }

        $enabled = isset($attributes['enabled']) ? (bool) $attributes['enabled'] : $target->enabled;

        $items[$index] = new Signatory(
            id: $id,
            name: isset($attributes['name']) ? (string) $attributes['name'] : $target->name,
            designation: isset($attributes['designation']) ? (string) $attributes['designation'] : $target->designation,
            signature: $signaturePath,
            seal: $sealPath,
            enabled: $enabled,
            showSignature: isset($attributes['show_signature']) ? (bool) $attributes['show_signature'] : $target->showSignature,
            showSeal: isset($attributes['show_seal']) ? (bool) $attributes['show_seal'] : $target->showSeal,
        );

        if ($enabled) {
            $items = $this->disableOthers($items, $id);
        }

        $this->writeAll($companyId, $items);

        return $items[$index];
    }

    public function delete(string $companyId, string $id): bool
    {
        $items = $this->all($companyId);
        $remaining = [];
        $deleted = false;

        foreach ($items as $item) {
            if ($item->id !== $id) {
                $remaining[] = $item;

                continue;
            }

            $deleted = true;
            $this->deleteImage($item->signature);
            $this->deleteImage($item->seal);
        }

        if (! $deleted) {
            return false;
        }

        $this->writeAll($companyId, $remaining);

        return true;
    }

    private function metaPath(string $companyId): string
    {
        return storage_path('app/signatories_'.$companyId.'.json');
    }

    private function imageDir(string $companyId): string
    {
        return storage_path('app/public/signatories/'.$companyId);
    }

    private function storeImage(UploadedFile $file, string $companyId): string
    {
        $imageDir = $this->imageDir($companyId);
        File::ensureDirectoryExists($imageDir);

        $ext = strtolower($file->extension() ?: (string) $file->getClientOriginalExtension());

        if (! in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
            abort(422, 'Unsupported image type.');
        }

        $id = Str::uuid()->toString();

        if ($ext === 'svg' || $ext === 'webp') {
            $filename = $id.'.'.$ext;
            $file->move($imageDir, $filename);
        } else {
            $image = @imagecreatefromstring($file->getContent());

            if ($image === false) {
                abort(422, 'The uploaded image could not be read.');
            }

            $filename = $id.'.png';
            $ok = imagepng($image, $imageDir.'/'.$filename, 9);
            imagedestroy($image);

            if (! $ok) {
                abort(422, 'The uploaded image could not be saved.');
            }
        }

        return 'signatories/'.$companyId.'/'.$filename;
    }

    private function deleteImage(?string $relative): void
    {
        if ($relative === null || $relative === '') {
            return;
        }

        $full = storage_path('app/public/'.$relative);

        if (File::exists($full)) {
            File::delete($full);
        }
    }

    /**
     * @param  array<int, Signatory>  $items
     * @return array<int, Signatory>
     */
    private function disableOthers(array $items, ?string $exceptId): array
    {
        return array_map(
            fn (Signatory $item) => $item->id === $exceptId
                ? $item
                : new Signatory(
                    id: $item->id,
                    name: $item->name,
                    designation: $item->designation,
                    signature: $item->signature,
                    seal: $item->seal,
                    enabled: false,
                    showSignature: $item->showSignature,
                    showSeal: $item->showSeal,
                ),
            $items,
        );
    }

    /**
     * @param  array<int, Signatory>  $items
     */
    private function writeAll(string $companyId, array $items): void
    {
        $path = $this->metaPath($companyId);
        File::ensureDirectoryExists(dirname($path));
        File::put(
            $path,
            json_encode(array_map(fn (Signatory $s) => $s->toArray(), $items), JSON_PRETTY_PRINT)
        );
    }
}
