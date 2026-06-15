<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PostTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test post creation and mock embedding lookup.
     */
    public function test_user_can_create_post(): void
    {
        $user = User::factory()->create();

        // Generate a mock 384-dimensional embedding vector (all-MiniLM-L6-v2 size)
        $mockEmbedding = array_fill(0, 384, 0.01);

        // Fake the FastAPI HTTP response
        Http::fake([
            'localhost:8001/embed' => Http::response(['embedding' => $mockEmbedding], 200)
        ]);

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/posts', [
            'content' => 'Trip to Goa was amazing!',
            'image_url' => 'https://example.com/goa.jpg'
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'id',
                'user_id',
                'content',
                'image_url',
                'authenticity_score',
                'created_at',
                'user'
            ]);

        $this->assertDatabaseHas('posts', [
            'user_id' => $user->id,
            'content' => 'Trip to Goa was amazing!',
            'image_url' => 'https://example.com/goa.jpg'
        ]);

        // Assert authenticity score is calculated (should be 1.0 for high quality non-spam post)
        $post = Post::first();
        $this->assertNotNull($post->embedding);
        $this->assertGreaterThan(0.5, $post->authenticity_score);
    }

    /**
     * Test post creation validation.
     */
    public function test_create_post_validation_fails_for_empty_content(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/posts', [
            'content' => '',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('content');
    }
}
