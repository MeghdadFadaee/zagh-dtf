<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $originalCollections = DB::table('collections')
            ->whereIn('slug_en', ['rose-and-thorn', 'sound-wave'])
            ->whereNull('cover');

        DB::table('designs')
            ->where('slug_en', 'skull-and-roses')
            ->where('original_path', 'originals/demo-skull-roses.png')
            ->whereIn('collection_id', (clone $originalCollections)->where('slug_en', 'rose-and-thorn')->select('id'))
            ->whereNull('published_at')
            ->update(['published_at' => now()]);

        $originalCollections->whereNull('published_at')->update(['published_at' => now()]);

        DB::table('collections')
            ->whereLike('cover', '%/rose-sheet.webp')
            ->orWhereLike('cover', '%/sound-sheet.webp')
            ->update(['cover' => null]);
    }

    public function down(): void
    {
        // The original publication state cannot be reconstructed after staff edits.
    }
};
