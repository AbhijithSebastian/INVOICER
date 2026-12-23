<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['invoices', 'estimates', 'recurring_invoices'] as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                if (! Schema::hasColumn($tableName, 'is_walk_in')) {
                    $table->boolean('is_walk_in')->default(false);
                }
                if (! Schema::hasColumn($tableName, 'customer_name')) {
                    $table->string('customer_name')->nullable();
                }
                if (! Schema::hasColumn($tableName, 'customer_email')) {
                    $table->string('customer_email')->nullable();
                }
                if (! Schema::hasColumn($tableName, 'customer_phone')) {
                    $table->string('customer_phone')->nullable();
                }
                if (! Schema::hasColumn($tableName, 'customer_billing_address')) {
                    $table->text('customer_billing_address')->nullable();
                }
                if (! Schema::hasColumn($tableName, 'customer_tax_id')) {
                    $table->string('customer_tax_id')->nullable();
                }
                if (! Schema::hasColumn($tableName, 'payment_method')) {
                    $table->string('payment_method')->nullable();
                }
                if (! Schema::hasColumn($tableName, 'payment_terms')) {
                    $table->string('payment_terms')->nullable();
                }
                if (! Schema::hasColumn($tableName, 'regularity')) {
                    $table->string('regularity')->nullable();
                }
                if (! Schema::hasColumn($tableName, 'sender_pan_cin')) {
                    $table->string('sender_pan_cin')->nullable();
                }
                if (! Schema::hasColumn($tableName, 'document_label')) {
                    $table->string('document_label')->nullable();
                }
                if (! Schema::hasColumn($tableName, 'po_number')) {
                    $table->string('po_number')->nullable();
                }
                if (! Schema::hasColumn($tableName, 'reference_number')) {
                    $table->string('reference_number')->nullable();
                }
                if (! Schema::hasColumn($tableName, 'upi_id')) {
                    $table->string('upi_id')->nullable();
                }
                if (! Schema::hasColumn($tableName, 'amount_in_words')) {
                    $table->text('amount_in_words')->nullable();
                }
                if (! Schema::hasColumn($tableName, 'signatory_name')) {
                    $table->string('signatory_name')->nullable();
                }
                if (! Schema::hasColumn($tableName, 'signatory_designation')) {
                    $table->string('signatory_designation')->nullable();
                }
                if (! Schema::hasColumn($tableName, 'validity_note')) {
                    $table->text('validity_note')->nullable();
                }
                if (! Schema::hasColumn($tableName, 'footer_registration')) {
                    $table->string('footer_registration')->nullable();
                }
                if (! Schema::hasColumn($tableName, 'signatory_id')) {
                    $table->string('signatory_id')->nullable();
                }
                if (! Schema::hasColumn($tableName, 'show_signature')) {
                    $table->boolean('show_signature')->nullable();
                }
                if (! Schema::hasColumn($tableName, 'show_seal')) {
                    $table->boolean('show_seal')->nullable();
                }
            });
        }

        foreach (['invoice_items', 'estimate_items'] as $itemTable) {
            if (! Schema::hasTable($itemTable)) {
                continue;
            }

            Schema::table($itemTable, function (Blueprint $table) use ($itemTable): void {
                if (! Schema::hasColumn($itemTable, 'hsn_sac')) {
                    $table->string('hsn_sac')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        $documentColumns = [
            'is_walk_in',
            'customer_name',
            'customer_email',
            'customer_phone',
            'customer_billing_address',
            'customer_tax_id',
            'payment_method',
            'payment_terms',
            'regularity',
            'sender_pan_cin',
            'document_label',
            'po_number',
            'upi_id',
            'amount_in_words',
            'signatory_name',
            'signatory_designation',
            'validity_note',
            'footer_registration',
        ];

        foreach (['invoices', 'estimates', 'recurring_invoices'] as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            $dropColumns = array_values(array_filter(
                $documentColumns,
                fn (string $column): bool => Schema::hasColumn($tableName, $column)
            ));

            if ($tableName === 'recurring_invoices' && Schema::hasColumn($tableName, 'reference_number')) {
                $dropColumns[] = 'reference_number';
            }

            if ($tableName === 'estimates') {
                foreach (['signatory_id', 'show_signature', 'show_seal'] as $estimateSignatoryCol) {
                    if (Schema::hasColumn($tableName, $estimateSignatoryCol)) {
                        $dropColumns[] = $estimateSignatoryCol;
                    }
                }
            }

            if ($dropColumns !== []) {
                Schema::table($tableName, function (Blueprint $table) use ($dropColumns): void {
                    $table->dropColumn($dropColumns);
                });
            }
        }

        foreach (['invoice_items', 'estimate_items'] as $itemTable) {
            if (Schema::hasTable($itemTable) && Schema::hasColumn($itemTable, 'hsn_sac')) {
                Schema::table($itemTable, function (Blueprint $table): void {
                    $table->dropColumn('hsn_sac');
                });
            }
        }
    }
};
