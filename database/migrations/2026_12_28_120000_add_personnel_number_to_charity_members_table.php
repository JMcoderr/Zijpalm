<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('charity_members', function (Blueprint $table) {
            $table->string('personnel_number', 32)->nullable()->unique();
        });
    }

    public function down(): void
    {
        if (DB::table('charity_members')->whereNotNull('personnel_number')->exists()) {
            throw new RuntimeException('Cannot remove personnel numbers while member data exists.');
        }

        Schema::table('charity_members', function (Blueprint $table) {
            $table->dropUnique(['personnel_number']);
            $table->dropColumn('personnel_number');
        });
    }
};
