<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Invoices now have one available template. Normalize every historical
     * value, including user defaults, so creating an invoice cannot send a
     * template name that validation rejects.
     */
    public function up(): void
    {
        foreach (['invoices', 'recurring_invoices'] as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'template_name')) {
                DB::table($table)
                    ->whereNotNull('template_name')
                    ->where('template_name', '!=', 'original_template')
                    ->update(['template_name' => 'original_template']);
            }
        }

        if (Schema::hasTable('user_settings')) {
            DB::table('user_settings')
                ->where('key', 'default_invoice_template')
                ->where(function ($query): void {
                    $query->whereNull('value')->orWhere('value', '!=', 'original_template');
                })
                ->update(['value' => 'original_template']);
        }
    }

    public function down(): void
    {
        // Data normalization is intentionally one-way; the legacy template
        // names are no longer offered, so restoring them would break creation.
    }
};
