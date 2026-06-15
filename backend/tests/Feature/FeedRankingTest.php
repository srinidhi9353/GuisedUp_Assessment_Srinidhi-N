<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Post;
use App\Models\Interaction;
use App\Services\FeedRankingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeedRankingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test feed ranking score order based on relationship depth.
     */
    public function test_feed_prioritizes_posts_from_interacted_users(): void
    {
        // 1. Create three users: Viewer (User A), Interacted (User B), Non-Interacted (User C)
        $userA = User::factory()->create(['name' => 'User A']);
        $userB = User::factory()->create(['name' => 'User B']);
        $userC = User::factory()->create(['name' => 'User C']);

        // 2. Create posts for B and C
        // Seed matching 384 dimensions vector
        $dummyVector = '[' . implode(',', array_fill(0, 384, 0.1)) . ']';

        $postB1 = Post::create([
            'user_id' => $userB->id,
            'content' => 'Post from User B',
            'authenticity_score' => 1.0,
            'embedding' => $dummyVector,
            'created_at' => now()->subHours(2)
        ]);

        $postC1 = Post::create([
            'user_id' => $userC->id,
            'content' => 'Post from User C',
            'authenticity_score' => 1.0,
            'embedding' => $dummyVector,
            'created_at' => now()->subMinutes(5) // C1 is newer, so it has higher recency score
        ]);

        // 3. Register interactions: User A interacts heavily with User B's posts
        // We log a reaction (weight = 2) and a view (weight = 1) from A on B's posts
        Interaction::create([
            'user_id' => $userA->id,
            'post_id' => $postB1->id,
            'type' => 'reaction'
        ]);

        Interaction::create([
            'user_id' => $userA->id,
            'post_id' => $postB1->id,
            'type' => 'view'
        ]);

        // 4. Fetch the feed via the service
        $feedService = new FeedRankingService();
        $rankedFeed = $feedService->getRankedFeed($userA->id);

        $feedItems = $rankedFeed->items();

        // 5. Assert that User B's post is ranked first due to relationship connection depth (weight = 0.40)
        // even though User C's post is much newer (higher recency score).
        $this->assertCount(2, $feedItems);
        $this->assertEquals($postB1->id, $feedItems[0]->id, "User B's post should rank higher due to interaction depth.");
        $this->assertEquals($postC1->id, $feedItems[1]->id, "User C's post should rank lower.");

        // Assert ranking scores are set
        $this->assertGreaterThan($feedItems[1]->ranking_score, $feedItems[0]->ranking_score);
    }
}
