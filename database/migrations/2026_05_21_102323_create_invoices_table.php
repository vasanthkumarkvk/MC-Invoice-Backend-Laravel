<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->foreignId('customer_id')->constrained()->onDelete('cascade');
            $table->string('invoice_number')->unique();
            $table->date('invoice_date');
            $table->date('due_date')->nullable();
            $table->enum('status', ['draft', 'sent', 'paid', 'overdue', 'cancelled'])->default('draft');
            $table->enum('type', ['regular', 'credit_note', 'debit_note'])->default('regular');
            
            // Financial fields
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('gst_amount', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);   // flat discount on whole invoice
            $table->decimal('adjustment_amount', 15, 2)->default(0); // positive or negative
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->boolean('round_off')->default(false);
            
            // Tax preferences
            $table->boolean('tds_applicable')->default(false);
            $table->decimal('tds_rate', 5, 2)->nullable();   // percentage
            $table->decimal('tds_amount', 15, 2)->nullable();
            $table->boolean('tcs_applicable')->default(false);
            $table->decimal('tcs_rate', 5, 2)->nullable();
            $table->decimal('tcs_amount', 15, 2)->nullable();
            $table->boolean('rcm_applicable')->default(false);
            
            // Notes & attachments
            $table->text('notes')->nullable();
            $table->text('terms_conditions')->nullable();
            $table->string('attachment')->nullable();   // file path
            
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('invoices');
    }
};