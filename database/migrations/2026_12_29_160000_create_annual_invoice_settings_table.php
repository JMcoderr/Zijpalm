<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('annual_invoice_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->decimal('default_amount', 10, 2);
        });

        DB::table('annual_invoice_settings')->insert(['id' => 1, 'default_amount' => '24.00']);
    }

    public function down(): void
    {
        Schema::dropIfExists('annual_invoice_settings');
    }
};
