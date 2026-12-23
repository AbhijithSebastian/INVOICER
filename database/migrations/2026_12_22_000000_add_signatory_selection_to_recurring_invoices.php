<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Let a recurring invoice template choose a signatory and override the
     * signature/seal visibility. Null means: use the company active signatory
     * and its own display flags, so existing schedules keep their current
     * rendering and generated invoices inherit the active signatory.
     */
    public function up(): void
    {
        Schema::table('recurring_invoices', function (Blueprint $table) {
            if (! Schema::hasColumn('recurring_invoices', 'signatory_id')) {
                $table->string('signatory_id')->nullable()->after('template_name');
            }
            if (! Schema::hasColumn('recurring_invoices', 'show_signature')) {
                $table->boolean('show_signature')->nullable()->after('signatory_id');
            }
            if (! Schema::hasColumn('recurring_invoices', 'show_seal')) {
                $table->boolean('show_seal')->nullable()->after('show_signature');
            }
        });
    }

    public function down(): void
    {
        Schema::table('recurring_invoices', function (Blueprint $table) {
            $table->dropColumn(['signatory_id', 'show_signature', 'show_seal']);
        });
    }
};
