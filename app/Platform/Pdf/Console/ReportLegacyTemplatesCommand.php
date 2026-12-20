<?php

namespace App\Platform\Pdf\Console;

use App\Platform\Pdf\Rendering\PdfTemplateUtils;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class ReportLegacyTemplatesCommand extends Command
{
    protected $signature = 'pdf:templates:report {--type=invoice}';

    protected $description = 'List custom templates that still live in resources/views instead of the pdf_templates disk.';

    public function handle(): int
    {
        $type = (string) $this->option('type');
        $legacy = PdfTemplateUtils::legacyCustomTemplates($type);

        if ($legacy === []) {
            $this->info("No legacy custom {$type} templates found in resources/views.");

            return self::SUCCESS;
        }

        $this->warn('Legacy custom templates found in resources/views (not deleted):');

        foreach ($legacy as $name) {
            $onDisk = Storage::disk('pdf_templates')->exists("{$type}/{$name}.blade.php");
            $this->line(" - {$name}".($onDisk ? ' (also on pdf_templates disk)' : ' (move to storage/app/templates/pdf/'.$type.'/)'));
        }

        return self::SUCCESS;
    }
}
