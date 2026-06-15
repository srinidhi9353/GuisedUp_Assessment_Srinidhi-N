<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SemanticSearchTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test semantic search sorting and similarity scores using pgvector.
     */
    public function test_semantic_search_returns_nearest_vector_posts(): void
    {
        $user = User::factory()->create();

        // 1. Create vectors: query vector is all 0.1s
        $queryVector = array_fill(0, 384, 0.1);
        
        // Post 1 matches the query exactly (all 0.1s)
        $vector1 = '[' . implode(',', array_fill(0, 384, 0.1)) . ']';
        
        // Post 2 is opposite/distant (all -0.1s)
        $vector2 = '[' . implode(',', array_fill(0, 384, -0.1)) . ']';

        Post::create([
            'user_id' => $user->id,
            'content' => 'Post matching exact search criteria',
            'authenticity_score' => 1.0,
            'embedding' => $vector1
        ]);

        Post::create([
            'user_id' => $user->id,
            'content' => 'Post with unrelated topic',
            'authenticity_score' => 1.0,
            'embedding' => $vector2
        ]);

        // 2. Fake the FastAPI embedding lookup for the search query
        Http::fake([
            'localhost:8001/embed' => Http::response(['embedding' => $queryVector], 200)
        ]);

        // 3. Perform search
        $response = $this->actingAs($user, 'sanctum')->getJson('/api/search?q=search+criteria');

        // 4. Assert response is 200 and closest post ranks first
        $response->assertStatus(200)
            ->assertJsonCount(2);

        $results = $response->json();
        
        $this->assertEquals('Post matching exact search criteria', $results[0]['content']);
        $this->assertEquals('Post with unrelated topic', $results[1]['content']);

        // Assert similarity calculation is accurate: exact match should have similarity of ~1.0
        $this->assertGreaterThan(0.9, (float) $results[0]['similarity']);
        $this->assertLessThan(0.0, (float) $results[1]['similarity']); // Opposite vector should have negative similarity
    }
}
