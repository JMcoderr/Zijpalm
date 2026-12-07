<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('charity_settings', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->text('value');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        if (DB::table('charity_settings')->exists()) {
            throw new RuntimeException('Cannot remove Lief & Leed settings while they contain data.');
        }

        Schema::dropIfExists('charity_settings');
    }
};
