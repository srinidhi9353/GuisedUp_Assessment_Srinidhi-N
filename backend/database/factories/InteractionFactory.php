<?php

namespace Database\Factories;

use App\Models\Interaction;
use App\Models\User;
use App\Models\Post;
use Illuminate\Database\Eloquent\Factories\Factory;

class InteractionFactory extends Factory
{
    protected $model = Interaction::class;

    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        $types = ['view', 'reaction', 'reply'];
        
        // Distribution of types: views are most common (60%), then reactions (30%), then replies (10%)
        $rand = rand(1, 10);
        if ($rand <= 6) {
            $type = 'view';
        } elseif ($rand <= 9) {
            $type = 'reaction';
        } else {
            $type = 'reply';
        }

        // Generate timestamps spread over the last 60 days
        $x = fake()->randomFloat(4, 0, 1);
        $daysAgo = $x * $x * 60;
        $createdAt = now()->subSeconds(intval($daysAgo * 24 * 3600));

        return [
            'user_id' => User::factory(),
            'post_id' => Post::factory(),
            'type' => $type,
            'created_at' => $createdAt
        ];
    }
}
