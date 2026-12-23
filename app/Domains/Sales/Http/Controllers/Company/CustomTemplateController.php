<?php

namespace App\Domains\Sales\Http\Controllers\Company;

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

    private const DEFAULT_TEMPLATE = 'original_template';

    private const RESERVED = ['invoice1', 'invoice2', 'invoice3', 'original_template'];

    /**
     * CSS at-rules that are harmless in a plain HTML template. Every other
     * `@name` token is treated as a Blade directive and rejected.
     *
     * @var list<string>
     */
    private const SAFE_CSS_AT_RULES = [
        'media', 'import', 'font-face', 'keyframes', '-webkit-keyframes', '-moz-keyframes',
        'supports', 'page', 'charset', 'layer', 'container', 'property', 'namespace',
        'scope', 'starting-style', 'counter-style', 'font-feature-values', 'viewport',
        'color-profile', 'document', 'position-try', 'font-palette-values',
    ];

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

        $names = array_values(array_unique(
            array_column(PdfTemplateUtils::getFormattedTemplates('invoice', ''), 'name')
        ));

        $templates = [];

        foreach ($names as $name) {
            $templates[] = [
                'name' => $name,
                'label' => Str::of($name)->replace(['_', '-'], ' ')->title()->toString(),
                'is_built_in' => in_array($name, self::BUILT_IN, true),
                'is_default' => $name === self::DEFAULT_TEMPLATE,
            ];
        }

        usort($templates, fn ($a, $b) => ($b['is_default'] <=> $a['is_default']) ?: ($b['is_built_in'] <=> $a['is_built_in']) ?: strcmp($a['name'], $b['name']));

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

        if ($slug === '' || in_array($slug, self::RESERVED, true)) {
            return response()->json([
                'message' => 'Invalid or reserved template name.',
            ], 422);
        }

        $raw = File::get($validated['html_file']->getRealPath());
        $error = $this->templateMarkupError($raw);

        if ($error !== null) {
            return response()->json([
                'message' => $error,
            ], 422);
        }

        Storage::disk('pdf_templates')->put(
            $this->diskDir().'/'.$slug.'.blade.php',
            $raw
        );

        return response()->json([
            'template' => [
                'name' => $slug,
                'label' => Str::of($slug)->replace('_', ' ')->title()->toString(),
                'is_built_in' => false,
                'is_default' => false,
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

        if (in_array($safeName, self::RESERVED, true)) {
            return response()->json([
                'message' => 'Built-in or reserved templates cannot be deleted.',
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

    private function templateMarkupError(string $html): ?string
    {
        if (preg_match('/<\?(?:php|=)?|\?>/i', $html) === 1) {
            return 'Template HTML must not contain PHP tags.';
        }

        if (preg_match('/\{\{|\{!!|!!\}|\}\}/', $html) === 1) {
            return 'Template HTML must not contain Blade expressions.';
        }

        if (preg_match_all('/(?<![A-Za-z0-9._%+-])@([A-Za-z_-][A-Za-z0-9_-]*)/', $html, $matches) > 0) {
            foreach ($matches[1] as $directive) {
                if (! in_array(strtolower($directive), self::SAFE_CSS_AT_RULES, true)) {
                    return 'Template HTML must not contain Blade directives.';
                }
            }
        }

        return null;
    }
}
