<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('invoices') && Schema::hasColumn('invoices', 'template_name')) {
            DB::table('invoices')
                ->where('template_name', 'invoice4')
                ->update(['template_name' => 'original_template']);
        }

        if (Schema::hasTable('recurring_invoices') && Schema::hasColumn('recurring_invoices', 'template_name')) {
            DB::table('recurring_invoices')
                ->where('template_name', 'invoice4')
                ->update(['template_name' => 'original_template']);
        }

        if (Schema::hasTable('user_settings')) {
            DB::table('user_settings')
                ->where('key', 'default_invoice_template')
                ->where('value', 'invoice4')
                ->update(['value' => 'original_template']);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('invoices') && Schema::hasColumn('invoices', 'template_name')) {
            DB::table('invoices')
                ->where('template_name', 'original_template')
                ->update(['template_name' => 'invoice4']);
        }

        if (Schema::hasTable('recurring_invoices') && Schema::hasColumn('recurring_invoices', 'template_name')) {
            DB::table('recurring_invoices')
                ->where('template_name', 'original_template')
                ->update(['template_name' => 'invoice4']);
        }

        if (Schema::hasTable('user_settings')) {
            DB::table('user_settings')
                ->where('key', 'default_invoice_template')
                ->where('value', 'original_template')
                ->update(['value' => 'invoice4']);
        }
    }
};
