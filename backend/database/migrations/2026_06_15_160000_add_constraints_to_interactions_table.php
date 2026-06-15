<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('interactions', function (Blueprint $table) {
            if (!Schema::hasColumn('interactions', 'updated_at')) {
                $table->timestamp('updated_at')->nullable()->after('created_at');
            }
        });

        DB::statement("
            DO $$
            BEGIN
                IF NOT EXISTS (
                    SELECT 1 FROM pg_constraint WHERE conname = 'interactions_type_check'
                ) THEN
                    ALTER TABLE interactions
                    ADD CONSTRAINT interactions_type_check
                    CHECK (type IN ('view', 'reaction', 'reply'));
                END IF;
            END $$;
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('ALTER TABLE interactions DROP CONSTRAINT IF EXISTS interactions_type_check');

        Schema::table('interactions', function (Blueprint $table) {
            if (Schema::hasColumn('interactions', 'updated_at')) {
                $table->dropColumn('updated_at');
            }
        });
    }
};
