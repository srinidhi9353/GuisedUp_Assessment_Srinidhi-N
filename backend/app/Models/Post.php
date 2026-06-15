<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Post extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'content',
        'image_url',
        'authenticity_score',
        'embedding'
    ];

    /**
     * Fields to exclude from JSON/array serialization (embedding is internal-only).
     */
    protected $hidden = ['embedding'];

    /**
     * Get the user that wrote the post.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the interactions for the post.
     */
    public function interactions(): HasMany
    {
        return $this->hasMany(Interaction::class);
    }

    /**
     * Scope a query to calculate cosine similarity against a query embedding vector.
     * The vector must be passed as a string representation e.g. '[0.1, 0.2, ...]'
     */
    public function scopeWithCosineSimilarity($query, string $queryVector)
    {
        return $query->selectRaw('posts.*, (1 - (posts.embedding <=> ?)) as similarity', [$queryVector]);
    }
}
