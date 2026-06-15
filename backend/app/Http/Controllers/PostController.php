<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Services\FeedRankingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PostController extends Controller
{
    protected FeedRankingService $feedService;

    public function __construct(FeedRankingService $feedService)
    {
        $this->feedService = $feedService;
    }

    /**
     * Create a new post.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'content'   => 'required|string',
            'image_url' => 'nullable|string|url',
        ]);

        $content  = $validated['content'];
        $imageUrl = $validated['image_url'] ?? null;

        $authenticityScore = $this->calculateAuthenticityScore($content);

        // Fetch embedding from Python AI service
        $embeddingString = null;
        $aiServiceUrl    = env('AI_SERVICE_URL', 'http://localhost:8001');

        try {
            $response = Http::timeout(5)->post($aiServiceUrl . '/embed', ['text' => $content]);
            if ($response->successful()) {
                $vec = $response->json('embedding');
                if (is_array($vec)) {
                    $embeddingString = '[' . implode(',', $vec) . ']';
                }
            }
        } catch (\Exception $e) {
            Log::error('Failed to connect to AI Service: ' . $e->getMessage());
        }

        $post = Post::create([
            'user_id'            => $request->user()->id,
            'content'            => $content,
            'image_url'          => $imageUrl,
            'authenticity_score' => $authenticityScore,
            'embedding'          => $embeddingString,
        ]);

        // Invalidate feed cache for the author
        FeedRankingService::invalidateUserCache($request->user()->id);

        $post->load('user');
        return response()->json($post, 201);
    }

    /**
     * Get the authenticated user's personalized ranked feed.
     */
    public function feed(Request $request)
    {
        $page    = max(1, (int) $request->query('page', 1));
        $perPage = 20;

        $paginator = $this->feedService->getRankedFeed($request->user()->id, $perPage, $page);

        return response()->json([
            'data'         => $paginator->items(),
            'current_page' => $paginator->currentPage(),
            'next_page'    => $paginator->hasMorePages() ? $paginator->currentPage() + 1 : null,
            'total'        => $paginator->total(),
        ]);
    }

    /**
     * Vector/Semantic search posts.
     */
    public function search(Request $request)
    {
        $request->validate(['q' => 'required|string|max:200']);

        $query        = trim($request->query('q'));
        $aiServiceUrl = env('AI_SERVICE_URL', 'http://localhost:8001');

        // Cache embeddings for identical search queries for 10 minutes
        $embeddingCacheKey = 'search_emb:' . md5(strtolower($query));
        $embeddingString   = Cache::remember($embeddingCacheKey, 600, function () use ($query, $aiServiceUrl) {
            try {
                $response = Http::timeout(4)->post($aiServiceUrl . '/embed', ['text' => $query]);
                if ($response->successful()) {
                    $vec = $response->json('embedding');
                    if (is_array($vec)) {
                        return '[' . implode(',', $vec) . ']';
                    }
                }
            } catch (\Exception $e) {
                Log::error('Search embedding failed: ' . $e->getMessage());
            }
            return null;
        });

        if (!$embeddingString) {
            return response()->json(['error' => 'AI Service unavailable. Please try again.'], 503);
        }

        // Cache the search results for 2 minutes for the same query
        $resultCacheKey = 'search_result:' . md5(strtolower($query));
        $posts = Cache::remember($resultCacheKey, 120, function () use ($embeddingString) {
            return Post::with('user:id,name,email')
                ->select(['id', 'user_id', 'content', 'image_url', 'authenticity_score', 'created_at', 'updated_at'])
                ->selectRaw('(1.0 - (posts.embedding <=> ?)) AS similarity', [$embeddingString])
                ->whereNotNull('posts.embedding')
                ->orderByRaw('(posts.embedding <=> ?) ASC', [$embeddingString])
                ->limit(10)
                ->get();
        });

        return response()->json($posts);
    }

    /**
     * Heuristic calculation of the authenticity score.
     */
    private function calculateAuthenticityScore(string $content): float
    {
        $score = 1.0;
        $len   = strlen($content);

        if ($len === 0) {
            return 0.0;
        }

        $upperCount   = preg_match_all('/[A-Z]/', $content);
        $lowerCount   = preg_match_all('/[a-z]/', $content);
        $totalLetters = $upperCount + $lowerCount;
        if ($totalLetters > 5) {
            $capsRatio = $upperCount / $totalLetters;
            if ($capsRatio > 0.3) {
                $score -= ($capsRatio - 0.3) * 0.6;
            }
        }

        $exclamations = substr_count($content, '!');
        $questions    = substr_count($content, '?');
        if ($exclamations > 3) {
            $score -= min(0.3, ($exclamations - 3) * 0.05);
        }
        if ($questions > 3) {
            $score -= min(0.2, ($questions - 3) * 0.05);
        }

        $spamWords    = ['free', 'win', 'cash', 'prize', 'click here', 'buy now', 'promo', 'discount', 'congratulations', 'winner'];
        $contentLower = strtolower($content);
        foreach ($spamWords as $word) {
            if (str_contains($contentLower, $word)) {
                $score -= 0.15;
            }
        }

        return (float) max(0.0, min(1.0, $score));
    }
}
