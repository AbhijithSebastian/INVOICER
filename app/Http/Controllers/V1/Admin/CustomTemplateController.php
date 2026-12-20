<?php

namespace App\Http\Controllers\V1\Admin;

use App\Platform\Http\Controller;
use App\Platform\Pdf\Rendering\PdfTemplateUtils;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CustomTemplateController extends Controller
{
    private const BUILT_IN = ['invoice1', 'invoice2', 'invoice3'];

    private function viewDir(): string
    {
        return resource_path('views/app/pdf/invoice');
    }

    private function diskDir(): string
    {
        return 'invoice';
    }

    private function authorizeOwner(Request $request): void
    {
        abort_unless($request->user()?->isOwner(), 403);
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorizeOwner($request);

        $names = [];

        foreach (self::BUILT_IN as $builtIn) {
            if (File::exists($this->viewDir().'/'.$builtIn.'.blade.php')) {
                $names[$builtIn] = true;
            }
        }

        foreach (Storage::disk('pdf_templates')->files($this->diskDir()) as $file) {
            if (Str::endsWith($file, '.blade.php')) {
                $names[Str::before(basename($file), '.blade.php')] = true;
            }
        }

        $templates = [];

        foreach (array_keys($names) as $name) {
            $templates[] = [
                'name' => $name,
                'label' => Str::of($name)->replace(['_', '-'], ' ')->title()->toString(),
                'is_built_in' => in_array($name, self::BUILT_IN, true),
            ];
        }

        usort($templates, fn ($a, $b) => ($b['is_built_in'] <=> $a['is_built_in']) ?: strcmp($a['name'], $b['name']));

        return response()->json([
            'templates' => $templates,
            'legacy_templates' => PdfTemplateUtils::legacyCustomTemplates('invoice'),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorizeOwner($request);

        $validated = $request->validate([
            'template_name' => ['required', 'string', 'max:50'],
            'html_file' => ['required', 'file', 'mimes:html,htm,txt', 'max:2048'],
        ]);

        $slug = Str::slug($validated['template_name'], '_');
        if ($slug === '' || in_array($slug, self::BUILT_IN, true)) {
            return response()->json([
                'message' => 'Invalid or reserved template name.',
            ], 422);
        }

        $raw = File::get($validated['html_file']->getRealPath());
        $sanitized = preg_replace('/<\?(?:php|=)?|\?>/i', '', $raw) ?? '';

        Storage::disk('pdf_templates')->put(
            $this->diskDir().'/'.$slug.'.blade.php',
            $sanitized
        );

        return response()->json([
            'template' => [
                'name' => $slug,
                'label' => Str::of($slug)->replace('_', ' ')->title()->toString(),
                'is_built_in' => false,
            ],
        ], 201);
    }

    public function destroy(Request $request, string $name): JsonResponse
    {
        $this->authorizeOwner($request);

        $safeName = basename($name);

        if (! preg_match('/^[a-z0-9_-]+$/i', $safeName)) {
            return response()->json([
                'message' => 'Invalid template name.',
            ], 422);
        }

        if (in_array($safeName, self::BUILT_IN, true)) {
            return response()->json([
                'message' => 'Built-in templates cannot be deleted.',
            ], 422);
        }

        $diskPath = $this->diskDir().'/'.$safeName.'.blade.php';

        if (Storage::disk('pdf_templates')->exists($diskPath)) {
            Storage::disk('pdf_templates')->delete($diskPath);

            return response()->json(['deleted' => true]);
        }

        return response()->json([
            'message' => 'Template not found.',
        ], 404);
    }
}
