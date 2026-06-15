<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Interaction extends Model
{
    use HasFactory;

    /**
     * Disable standard timestamps since we only have created_at.
     */
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'post_id',
        'type',
        'created_at'
    ];

    protected $casts = [
        'created_at' => 'datetime'
    ];

    /**
     * Get the user who performed the interaction.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the post that was interacted with.
     */
    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }
}
