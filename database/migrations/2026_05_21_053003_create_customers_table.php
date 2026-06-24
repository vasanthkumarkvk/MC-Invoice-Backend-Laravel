<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->string('mobile')->nullable();
            $table->string('email')->nullable();
            $table->string('gstin')->nullable();
            $table->text('billing_address')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('pincode')->nullable();
            $table->decimal('opening_balance', 15, 2)->default(0);
            $table->string('profile_image')->nullable();
            $table->string('pan')->nullable();
            // price_list could be a relation later – keep as string for now
            $table->string('price_list')->nullable();
            $table->decimal('debit_limit', 15, 2)->nullable();
            $table->string('tags')->nullable(); // comma separated or JSON
            $table->text('notes')->nullable();
            $table->text('cc_emails')->nullable(); // comma separated
            $table->integer('default_due_days')->nullable();
            // Bank details
            $table->string('bank_name')->nullable();
            $table->string('account_number')->nullable();
            $table->string('ifsc_code')->nullable();
            $table->string('branch')->nullable();
            $table->string('upi_id')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('customers');
    }
};