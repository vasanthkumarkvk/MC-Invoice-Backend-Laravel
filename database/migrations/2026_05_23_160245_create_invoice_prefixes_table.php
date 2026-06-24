<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('invoice_prefixes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->string('prefix', 10)->unique(); // unique across all companies? better per company? let's make per company unique with composite index
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->unique(['company_id', 'prefix']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('invoice_prefixes');
    }
};