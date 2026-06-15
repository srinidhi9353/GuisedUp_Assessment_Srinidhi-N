<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Pagination\LengthAwarePaginator;

class FeedRankingService
{
    /**
     * Get the ranked feed for the authenticated user.
     *
     * Ranking Formula:
     * score = 0.40 * relationship_depth (normalized)
     *       + 0.30 * semantic_similarity
     *       + 0.20 * authenticity_score
     *       + 0.10 * recency_score
     *
     * @param int $userId The authenticated user's ID
     * @param int $perPage Number of posts per page
     * @param int $page Current page number
     * @return LengthAwarePaginator
     */
    public function getRankedFeed(int $userId, int $perPage = 20, int $page = 1): LengthAwarePaginator
    {
        $cacheKey = "feed:user:{$userId}:page:{$page}:per:{$perPage}";

        // Cache feed results for 45 seconds per user/page to avoid re-running the heavy query
        $result = Cache::remember($cacheKey, 45, function () use ($userId, $perPage, $page) {
            return $this->computeRankedFeed($userId, $perPage, $page);
        });

        return new LengthAwarePaginator(
            $result['posts'],
            $result['total'],
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );
    }

    /**
     * Compute the ranked feed — runs the heavy SQL query.
     * Result is cached by getRankedFeed().
     */
    private function computeRankedFeed(int $userId, int $perPage, int $page): array
    {
        $offset = ($page - 1) * $perPage;

        // Single query using window function COUNT(*) OVER() to avoid a second COUNT query.
        // The CTE computes the user's interest profile once and reuses it.
        // The depth subquery is pre-aggregated per author, not per post, keeping it fast.
        $rows = DB::select("
            WITH
            -- User interest profile: average embedding of posts they interacted with
            user_profile AS (
                SELECT avg(p.embedding) AS profile_emb
                FROM interactions i
                JOIN posts p ON p.id = i.post_id
                WHERE i.user_id = :user_id
                  AND p.embedding IS NOT NULL
            ),
            -- Relationship depth per author (aggregated interaction score from this user)
            depth_per_author AS (
                SELECT ap.user_id AS author_id,
                    SUM(CASE i.type
                        WHEN 'reply'    THEN 3
                        WHEN 'reaction' THEN 2
                        WHEN 'view'     THEN 1
                        ELSE 0 END
                    ) AS raw_depth
                FROM interactions i
                JOIN posts ap ON ap.id = i.post_id
                WHERE i.user_id = :user_id2
                GROUP BY ap.user_id
            ),
            -- Ranked candidates with all scoring columns
            ranked AS (
                SELECT
                    posts.id,
                    posts.user_id,
                    posts.content,
                    posts.image_url,
                    posts.authenticity_score,
                    posts.created_at,
                    posts.updated_at,
                    users.name  AS author_name,
                    users.email AS author_email,
                    COALESCE(d.raw_depth, 0) AS raw_depth,
                    (1.0 - EXP(-0.1 * COALESCE(d.raw_depth, 0)))                          AS relationship_depth,
                    COALESCE(1.0 - (posts.embedding <=> (SELECT profile_emb FROM user_profile)), 0.5) AS semantic_similarity,
                    EXP(-0.01 * GREATEST(0.0, EXTRACT(EPOCH FROM (NOW() - posts.created_at)) / 3600.0)) AS recency_score,
                    (
                        0.40 * (1.0 - EXP(-0.1 * COALESCE(d.raw_depth, 0)))
                      + 0.30 * COALESCE(1.0 - (posts.embedding <=> (SELECT profile_emb FROM user_profile)), 0.5)
                      + 0.20 * posts.authenticity_score
                      + 0.10 * EXP(-0.01 * GREATEST(0.0, EXTRACT(EPOCH FROM (NOW() - posts.created_at)) / 3600.0))
                    ) AS ranking_score,
                    COUNT(*) OVER() AS total_count
                FROM posts
                JOIN users ON users.id = posts.user_id
                LEFT JOIN depth_per_author d ON d.author_id = posts.user_id
                WHERE posts.embedding IS NOT NULL
            )
            SELECT * FROM ranked
            ORDER BY ranking_score DESC, created_at DESC
            LIMIT :lim OFFSET :off
        ", [
            'user_id'  => $userId,
            'user_id2' => $userId,
            'lim'      => $perPage,
            'off'      => $offset,
        ]);

        $total = count($rows) > 0 ? (int) $rows[0]->total_count : 0;

        $posts = collect($rows)->map(function ($item) {
            $post = new \App\Models\Post();
            $post->id                 = $item->id;
            $post->user_id            = $item->user_id;
            $post->content            = $item->content;
            $post->image_url          = $item->image_url;
            $post->authenticity_score = $item->authenticity_score;
            $post->created_at         = $item->created_at;
            $post->updated_at         = $item->updated_at;
            $post->setAttribute('author_name',        $item->author_name);
            $post->setAttribute('author_email',       $item->author_email);
            $post->setAttribute('ranking_score',      (float) $item->ranking_score);
            $post->setAttribute('relationship_depth', (float) $item->relationship_depth);
            $post->setAttribute('semantic_similarity',(float) $item->semantic_similarity);
            $post->setAttribute('recency_score',      (float) $item->recency_score);
            return $post;
        });

        return ['posts' => $posts, 'total' => $total];
    }

    /**
     * Invalidate cached feed pages for a user (call after new interaction/post).
     */
    public static function invalidateUserCache(int $userId): void
    {
        // Clear the first 5 pages — the most commonly viewed
        for ($p = 1; $p <= 5; $p++) {
            Cache::forget("feed:user:{$userId}:page:{$p}:per:20");
        }
    }
}
