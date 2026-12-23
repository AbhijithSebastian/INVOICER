<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['invoices', 'estimates', 'recurring_invoices'] as $tableName) {
            if (Schema::hasTable($tableName) && ! Schema::hasColumn($tableName, 'section_extra_fields')) {
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->json('section_extra_fields')->nullable();
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['invoices', 'estimates', 'recurring_invoices'] as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'section_extra_fields')) {
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->dropColumn('section_extra_fields');
                });
            }
        }
    }
};
