<?php

namespace App\Domains\Sales\Application;

use App\Domains\Sales\Models\Signatory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;

class SignatoryService
{
    private const ALLOWED_EXTENSIONS = ['png', 'jpg', 'jpeg', 'webp', 'svg'];

    /**
     * @return array<int, Signatory>
     */
    public function all(string $companyId): array
    {
        return $this->withLock($companyId, fn () => $this->readAll($companyId), false);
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

    public function find(string $companyId, string $id): ?Signatory
    {
        foreach ($this->all($companyId) as $signatory) {
            if ($signatory->id === $id) {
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
        return $this->withLock($companyId, function () use ($companyId, $attributes, $signature, $seal): Signatory {
            $entry = new Signatory(
                id: Str::uuid()->toString(),
                name: (string) $attributes['name'],
                designation: (string) ($attributes['designation'] ?? ''),
                signature: $signature ? $this->storeImage($signature, $companyId) : null,
                seal: $seal ? $this->storeImage($seal, $companyId) : null,
                enabled: (bool) ($attributes['enabled'] ?? true),
                showSignature: (bool) ($attributes['show_signature'] ?? true),
                showSeal: (bool) ($attributes['show_seal'] ?? ($seal !== null)),
            );

            $items = $this->readAll($companyId);

            if ($entry->enabled) {
                $items = $this->disableOthers($items, null);
            }

            $items[] = $entry;
            $this->writeAll($companyId, $items);

            return $entry;
        });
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
        return $this->withLock($companyId, function () use ($companyId, $id, $attributes, $signature, $seal): ?Signatory {
            $items = $this->readAll($companyId);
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
        });
    }

    public function delete(string $companyId, string $id): bool
    {
        return $this->withLock($companyId, function () use ($companyId, $id): bool {
            $items = $this->readAll($companyId);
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
        });
    }

    /**
     * @return array<int, Signatory>
     */
    private function readAll(string $companyId): array
    {
        $path = $this->metaPath($companyId);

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

    private function withLock(string $companyId, callable $callback, bool $exclusive = true): mixed
    {
        $path = $this->lockPath($companyId);
        File::ensureDirectoryExists(dirname($path));

        $handle = @fopen($path, 'c');

        if ($handle === false) {
            throw new RuntimeException('Could not open the signatory storage lock.');
        }

        try {
            if (! flock($handle, $exclusive ? LOCK_EX : LOCK_SH)) {
                throw new RuntimeException('Could not lock the signatory storage.');
            }

            return $callback();
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    private function companyKey(string $companyId): string
    {
        $key = preg_replace('/[^A-Za-z0-9_-]/', '', $companyId) ?? '';

        return $key !== '' ? $key : 'default';
    }

    private function metaPath(string $companyId): string
    {
        return storage_path('app/signatories_'.$this->companyKey($companyId).'.json');
    }

    private function lockPath(string $companyId): string
    {
        return storage_path('app/signatories_'.$this->companyKey($companyId).'.lock');
    }

    private function imageDir(string $companyId): string
    {
        return storage_path('app/public/signatories/'.$this->companyKey($companyId));
    }

    private function storeImage(UploadedFile $file, string $companyId): string
    {
        $key = $this->companyKey($companyId);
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
            $content = $file->getContent();
            $image = @imagecreatefromstring($content);

            if ($image === false) {
                abort(422, 'The uploaded image could not be read.');
            }

            if ($ext === 'png') {
                // Copy the uploaded PNG bytes as-is so the alpha channel stays
                // intact. Re-encoding through GD without alpha flags turns
                // transparent pixels black.
                imagedestroy($image);
                $filename = $id.'.png';

                if (File::put($imageDir.'/'.$filename, $content) === false) {
                    abort(422, 'The uploaded image could not be saved.');
                }
            } else {
                // JPEG has no alpha, but keep the flags set so any future
                // conversion path does not drop transparency.
                imagealphablending($image, false);
                imagesavealpha($image, true);

                $filename = $id.'.png';
                $ok = imagepng($image, $imageDir.'/'.$filename, 9);
                imagedestroy($image);

                if (! $ok) {
                    abort(422, 'The uploaded image could not be saved.');
                }
            }
        }

        return 'signatories/'.$key.'/'.$filename;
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
