<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            // Add company foreign key
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            // Add mobile (must be unique)
            $table->string('mobile')->unique()->after('email');
            // Add role column
            $table->enum('role', ['admin', 'manager', 'user'])->default('user')->after('mobile');
            // Make email nullable (since we use mobile for login)
            $table->string('email')->nullable()->change();
        });
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['company_id']);
            $table->dropColumn(['company_id', 'mobile', 'role']);
            $table->string('email')->nullable(false)->change();
        });
    }
};