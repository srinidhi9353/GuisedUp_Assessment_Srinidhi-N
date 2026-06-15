<?php

namespace App\Http\Controllers;

use App\Models\Interaction;
use App\Services\FeedRankingService;
use Illuminate\Http\Request;

class InteractionController extends Controller
{
    /**
     * Store a new interaction and invalidate the viewer's feed cache
     * so relationship depth scores reflect the latest activity.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'post_id' => 'required|integer|exists:posts,id',
            'type'    => 'required|string|in:view,reply,reaction',
        ]);

        $interaction = Interaction::create([
            'user_id'    => $request->user()->id,
            'post_id'    => $validated['post_id'],
            'type'       => $validated['type'],
            'created_at' => now(),
        ]);

        FeedRankingService::invalidateUserCache($request->user()->id);

        return response()->json($interaction, 201);
    }
}
