<?php

namespace App\Domains\Sales\Http\Controllers\Company;

use App\Domains\Sales\Application\SignatoryService;
use App\Domains\Sales\Models\Signatory;
use App\Platform\Http\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SignatoryController extends Controller
{
    public function __construct(private readonly SignatoryService $signatories) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorizeOwner($request);

        $list = array_map(
            fn (Signatory $signatory) => $signatory->toArray(),
            $this->signatories->all($this->companyId($request)),
        );

        return response()->json(['signatories' => $list]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorizeOwner($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
        ] + $this->rules());

        $signatory = $this->signatories->create(
            $this->companyId($request),
            $validated,
            $validated['signature'] ?? null,
            $validated['seal'] ?? null,
        );

        return response()->json(['signatory' => $signatory->toArray()], 201);
    }

    /**
     * Signatory choices for the invoice create/edit form. Available to any
     * company member, unlike the owner-only admin CRUD above.
     */
    public function options(Request $request): JsonResponse
    {
        $list = array_map(
            fn (Signatory $signatory) => [
                'id' => $signatory->id,
                'name' => $signatory->name,
                'designation' => $signatory->designation,
                'enabled' => $signatory->enabled,
                'show_signature' => $signatory->showSignature,
                'show_seal' => $signatory->showSeal,
                'signature' => $signatory->signature,
                'seal' => $signatory->seal,
            ],
            $this->signatories->all($this->companyId($request)),
        );

        return response()->json(['signatories' => $list]);
    }

    public function active(Request $request): JsonResponse
    {
        $this->authorizeOwner($request);

        $active = $this->signatories->active($this->companyId($request));

        return response()->json(['signatory' => $active?->toArray()]);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $this->authorizeOwner($request);

        $validated = $request->validate($this->rules());

        $signatory = $this->signatories->update(
            $this->companyId($request),
            $id,
            $validated,
            $validated['signature'] ?? null,
            $validated['seal'] ?? null,
        );

        if ($signatory === null) {
            return response()->json(['message' => 'Signatory not found.'], 404);
        }

        return response()->json(['signatory' => $signatory->toArray()]);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $this->authorizeOwner($request);

        if (! $this->signatories->delete($this->companyId($request), $id)) {
            return response()->json(['message' => 'Signatory not found.'], 404);
        }

        return response()->json(['deleted' => true]);
    }

    private function companyId(Request $request): string
    {
        return (string) (
            $request->header('company')
            ?: $request->user()?->companies()->first()?->id
            ?: 'default'
        );
    }

    private function authorizeOwner(Request $request): void
    {
        abort_unless($request->user()?->isOwner(), 403);
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function rules(): array
    {
        return [
            'name' => ['nullable', 'string', 'max:80'],
            'designation' => ['nullable', 'string', 'max:120'],
            'signature' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg', 'max:4096'],
            'seal' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg', 'max:4096'],
            'enabled' => ['nullable', 'boolean'],
            'show_signature' => ['nullable', 'boolean'],
            'show_seal' => ['nullable', 'boolean'],
            'remove_signature' => ['nullable', 'boolean'],
            'remove_seal' => ['nullable', 'boolean'],
        ];
    }
}
