<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $name = 'email-reserve-upgrade';
        $content = DB::table('contents')->where('name', $name)->first(['id', 'title']);

        if ($content?->title === null) {
            return;
        }

        $title = preg_replace('/\b(een)\h+een(?=\h+plekje\b)/iu', '$1', $content->title);
        if ($title === $content->title) {
            return;
        }

        DB::table('contents')->where('id', $content->id)->update(['title' => $title]);
        Cache::forget($name);
    }

    public function down(): void
    {
        // Do not reintroduce a typo or overwrite a title edited after the fix.
    }
};
