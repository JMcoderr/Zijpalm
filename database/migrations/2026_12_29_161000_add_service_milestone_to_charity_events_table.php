<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('charity_events', function (Blueprint $table) {
            $table->unsignedSmallInteger('service_milestone_months')->nullable();
        });

        // The legacy event IDs are independent of Zijpalm's local IDs and editable titles.
        foreach ([6 => 150, 7 => 300, 8 => 480] as $sourceId => $months) {
            DB::table('charity_events')->where('source_event_id', $sourceId)->update(['service_milestone_months' => $months]);
        }
    }

    public function down(): void
    {
        Schema::table('charity_events', function (Blueprint $table) {
            $table->dropColumn('service_milestone_months');
        });
    }
};
