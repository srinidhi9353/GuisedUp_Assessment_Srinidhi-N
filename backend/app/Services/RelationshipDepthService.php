<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class RelationshipDepthService
{
    /**
     * Compute the relationship depth of userA towards userB.
     *
     * Weighted scoring:
     * - reply = 3
     * - reaction = 2
     * - view = 1
     *
     * @param int $userAId The user viewing the feed / initiating interaction
     * @param int $userBId The author of the post
     * @return float The connection depth score
     */
    public function getDepth(int $userAId, int $userBId): float
    {
        if ($userAId === $userBId) {
            // Self-interactions don't boost relationship depth for the feed
            return 0.0;
        }

        $result = DB::table('interactions')
            ->join('posts', 'interactions.post_id', '=', 'posts.id')
            ->where('interactions.user_id', $userAId)
            ->where('posts.user_id', $userBId)
            ->selectRaw("
                COALESCE(SUM(
                    CASE 
                        WHEN interactions.type = 'reply' THEN 3
                        WHEN interactions.type = 'reaction' THEN 2
                        WHEN interactions.type = 'view' THEN 1
                        ELSE 0
                    END
                ), 0) as depth
            ")
            ->first();

        return (float) ($result->depth ?? 0.0);
    }
}
