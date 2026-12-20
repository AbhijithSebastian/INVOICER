<?php

namespace App\Http\Controllers\V1\Admin;

use App\Platform\Http\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class SignatoryController extends Controller
{
    private function companyId(Request $request): string
    {
        return (string) ($request->header('company') ?: $request->user()?->companies()->first()?->id ?: 'default');
    }

    private function metaPath(string $companyId): string
    {
        return storage_path('app/signatories_'.$companyId.'.json');
    }

    private function legacyMetaPath(): string
    {
        return storage_path('app/signatories.json');
    }

    private function imageDir(string $companyId): string
    {
        return storage_path('app/public/signatories/'.$companyId);
    }

    /** @return array<int, array<string, string>> */
    private function readAll(string $companyId): array
    {
        $path = $this->metaPath($companyId);
        if (! File::exists($path)) {
            $path = $this->legacyMetaPath();
            if (! File::exists($path)) {
                return [];
            }
        }

        $decoded = json_decode(File::get($path), true);

        return is_array($decoded) ? $decoded : [];
    }

    /** @param array<int, array<string, string>> $items */
    private function writeAll(string $companyId, array $items): void
    {
        $path = $this->metaPath($companyId);
        File::ensureDirectoryExists(dirname($path));
        File::put($path, json_encode(array_values($items), JSON_PRETTY_PRINT));
    }

    private function authorizeOwner(Request $request): void
    {
        abort_unless($request->user()?->isOwner(), 403);
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorizeOwner($request);

        $companyId = $this->companyId($request);

        return response()->json(['signatories' => $this->readAll($companyId)]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorizeOwner($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'signature' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ]);

        $companyId = $this->companyId($request);
        $imageDir = $this->imageDir($companyId);
        File::ensureDirectoryExists($imageDir);

        $id = Str::uuid()->toString();
        $ext = $validated['signature']->getClientOriginalExtension() ?: 'png';
        $filename = $id.'.'.$ext;
        $validated['signature']->move($imageDir, $filename);

        $items = $this->readAll($companyId);
        $entry = [
            'id' => $id,
            'name' => $validated['name'],
            'image_path' => 'signatories/'.$companyId.'/'.$filename,
        ];
        $items[] = $entry;
        $this->writeAll($companyId, $items);

        return response()->json(['signatory' => $entry], 201);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $this->authorizeOwner($request);

        $companyId = $this->companyId($request);
        $items = $this->readAll($companyId);
        $remaining = [];
        $deleted = false;

        foreach ($items as $item) {
            if (($item['id'] ?? '') === $id) {
                $deleted = true;
                $fullPath = storage_path('app/public/'.($item['image_path'] ?? ''));
                if (File::exists($fullPath)) {
                    File::delete($fullPath);
                }

                continue;
            }
            $remaining[] = $item;
        }

        if (! $deleted) {
            return response()->json(['message' => 'Signatory not found.'], 404);
        }

        $this->writeAll($companyId, $remaining);

        return response()->json(['deleted' => true]);
    }
}
