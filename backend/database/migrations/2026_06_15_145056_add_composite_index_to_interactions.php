<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Adds a composite index on (user_id, post_id) for the depth subquery in FeedRankingService,
     * and a partial index on interactions(post_id) for faster interaction lookups.
     */
    public function up(): void
    {
        Schema::table('interactions', function (Blueprint $table) {
            // Composite index: speeds up the depth CTE query which filters by user_id then joins on post_id
            $table->index(['user_id', 'post_id'], 'interactions_user_post_idx');
        });

        // BRIN index on interactions.created_at for time-range scans (very lightweight, append-only table)
        DB::statement('CREATE INDEX IF NOT EXISTS interactions_created_brin ON interactions USING brin (created_at);');

        // Also index posts.created_at DESC for the recency feed ordering
        DB::statement('CREATE INDEX IF NOT EXISTS posts_created_desc ON posts (created_at DESC);');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('interactions', function (Blueprint $table) {
            $table->dropIndex('interactions_user_post_idx');
        });
        DB::statement('DROP INDEX IF EXISTS interactions_created_brin;');
        DB::statement('DROP INDEX IF EXISTS posts_created_desc;');
    }
};
