<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->enum('type', ['product', 'service'])->default('product');
            $table->string('name');
            $table->string('sku')->nullable(); // SKU code
            $table->string('hsn_sac_code')->nullable(); // HSN for product, SAC for service
            $table->string('category')->nullable();
            $table->decimal('selling_price', 15, 2)->default(0);
            $table->decimal('purchase_price', 15, 2)->default(0);
            $table->string('unit')->nullable(); // e.g., Nos, Kg, Litre
            $table->decimal('gst_rate', 5, 2)->default(0); // 0, 5, 12, 18, 28
            $table->integer('opening_stock')->default(0); // for products, services can be 0/null
            $table->integer('low_stock_alert')->nullable(); // only for products
            $table->text('description')->nullable();
            $table->string('image')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('products');
    }
};