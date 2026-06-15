<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InteractionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test interaction creation.
     */
    public function test_user_can_interact_with_post(): void
    {
        $user = User::factory()->create();
        $author = User::factory()->create();
        $post = Post::create([
            'user_id' => $author->id,
            'content' => 'Sample post content',
            'authenticity_score' => 1.0,
            'embedding' => '[' . implode(',', array_fill(0, 384, 0.0)) . ']'
        ]);

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/interactions', [
            'post_id' => $post->id,
            'type' => 'reaction'
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'user_id' => $user->id,
                'post_id' => $post->id,
                'type' => 'reaction'
            ]);

        $this->assertDatabaseHas('interactions', [
            'user_id' => $user->id,
            'post_id' => $post->id,
            'type' => 'reaction'
        ]);
    }

    /**
     * Test validation on interactions creation.
     */
    public function test_interaction_validation_fails_for_invalid_type(): void
    {
        $user = User::factory()->create();
        $post = Post::create([
            'user_id' => $user->id,
            'content' => 'Sample post content',
            'authenticity_score' => 1.0,
            'embedding' => '[' . implode(',', array_fill(0, 384, 0.0)) . ']'
        ]);

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/interactions', [
            'post_id' => $post->id,
            'type' => 'share' // invalid type
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('type');
    }
}
