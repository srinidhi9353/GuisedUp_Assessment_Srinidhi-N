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
        // Ensure pgvector extension is enabled
        DB::statement('CREATE EXTENSION IF NOT EXISTS vector;');

        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->text('content');
            $table->string('image_url')->nullable();
            $table->double('authenticity_score')->default(0.0);
            $table->timestamps();
        });

        // Add vector embedding column (all-MiniLM-L6-v2 uses 384 dimensions)
        DB::statement('ALTER TABLE posts ADD COLUMN embedding vector(384) NULL;');

        // Add indexes for performance
        Schema::table('posts', function (Blueprint $table) {
            $table->index('user_id');
            $table->index('created_at');
        });

        // Create HNSW index for fast cosine similarity search
        DB::statement('CREATE INDEX posts_embedding_cosine_idx ON posts USING hnsw (embedding vector_cosine_ops);');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('posts');
    }
};
