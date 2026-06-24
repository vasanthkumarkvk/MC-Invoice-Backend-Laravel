<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('invoice_item_purchase_item', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_item_id')->constrained()->onDelete('cascade');
            $table->foreignId('purchase_item_id')->constrained()->onDelete('cascade');
            $table->decimal('quantity', 12, 2);   // how many units taken from this batch
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('invoice_item_purchase_item');
    }
};