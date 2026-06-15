<?php

namespace Tests\Feature;

use App\Models\Interaction;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeedApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test authenticated feed endpoint returns paginated ranked results.
     */
    public function test_feed_endpoint_requires_authentication(): void
    {
        $this->getJson('/api/feed')->assertStatus(401);
    }

    /**
     * Test feed endpoint pagination metadata and page size.
     */
    public function test_feed_endpoint_returns_paginated_ranked_posts(): void
    {
        $viewer = User::factory()->create();
        $author = User::factory()->create();
        $vector = '[' . implode(',', array_fill(0, 384, 0.1)) . ']';

        $post = Post::create([
            'user_id' => $author->id,
            'content' => 'Ranked feed post',
            'authenticity_score' => 1.0,
            'embedding' => $vector,
        ]);

        Interaction::create([
            'user_id' => $viewer->id,
            'post_id' => $post->id,
            'type' => 'reaction',
            'created_at' => now(),
        ]);

        $response = $this->actingAs($viewer, 'sanctum')->getJson('/api/feed?page=1');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data',
                'current_page',
                'next_page',
                'total',
            ])
            ->assertJsonPath('current_page', 1)
            ->assertJsonCount(1, 'data');
    }
}
