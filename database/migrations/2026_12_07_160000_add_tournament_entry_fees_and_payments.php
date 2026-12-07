<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tournaments', function (Blueprint $table) {
            $table->decimal('entry_fee', 8, 2)->nullable();
        });

        Schema::table('tournament_participants', function (Blueprint $table) {
            $table->boolean('is_paid')->default(true);
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('tournament_participant_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tournament_participant_id');
        });

        Schema::table('tournament_participants', function (Blueprint $table) {
            $table->dropColumn('is_paid');
        });

        Schema::table('tournaments', function (Blueprint $table) {
            $table->dropColumn('entry_fee');
        });
    }
};
