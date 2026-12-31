<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ext_bxtools_tools', function (Blueprint $table): void {
            $table->string('name', 20)->primary();
            $table->boolean('is_on')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
        });
        // How often, never who.
        Schema::create('ext_bxtools_days', function (Blueprint $table): void {
            $table->date('day');
            $table->string('name', 20);
            $table->unsignedInteger('seen')->default(0);
            $table->unsignedInteger('used')->default(0);
            $table->unsignedInteger('sent')->default(0);
            $table->primary(['day', 'name']);
        });
        Schema::create('ext_bxtools_goods', function (Blueprint $table): void {
            $table->foreignId('product_id')->primary()->constrained('products')->cascadeOnDelete();
            $table->unsignedInteger('memory');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ext_bxtools_goods');
        Schema::dropIfExists('ext_bxtools_days');
        Schema::dropIfExists('ext_bxtools_tools');
    }
};
