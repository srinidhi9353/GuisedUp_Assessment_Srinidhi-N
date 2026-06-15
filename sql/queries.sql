-- ==========================================
-- Guised Up - SQL Analytical Queries
-- Database: PostgreSQL (with pgvector)
-- ==========================================

-- ----------------------------------------------------
-- D1: Top 10 Active Users
-- Ranks users based on their total combined activity (posts + interactions).
-- ----------------------------------------------------
SELECT 
    u.id as user_id,
    u.name,
    u.email,
    COUNT(DISTINCT p.id) as total_posts,
    COUNT(DISTINCT i.id) as total_interactions,
    (COUNT(DISTINCT p.id) + COUNT(DISTINCT i.id)) as activity_score
FROM users u
LEFT JOIN posts p ON u.id = p.user_id
LEFT JOIN interactions i ON u.id = i.user_id
GROUP BY u.id, u.name, u.email
ORDER BY activity_score DESC, u.id ASC
LIMIT 10;


-- ----------------------------------------------------
-- D2: Posts from Most Interacted Users for a Specific User
-- Fetches posts written by authors with whom a specific user has interacted with the most.
-- Replace ':specific_user_id' with the target user's ID.
-- ----------------------------------------------------
WITH interacted_authors AS (
    SELECT 
        author_posts.user_id as author_id,
        COUNT(i.id) as interaction_count
    FROM interactions i
    JOIN posts author_posts ON i.post_id = author_posts.id
    WHERE i.user_id = :specific_user_id
    GROUP BY author_posts.user_id
    ORDER BY interaction_count DESC
)
SELECT 
    p.id as post_id,
    p.content,
    p.image_url,
    p.authenticity_score,
    p.created_at,
    p.user_id as author_id,
    u.name as author_name,
    ia.interaction_count as times_interacted_with_author
FROM posts p
JOIN users u ON p.user_id = u.id
JOIN interacted_authors ia ON p.user_id = ia.author_id
ORDER BY ia.interaction_count DESC, p.created_at DESC;


-- ----------------------------------------------------
-- D3: Posts Viewed > 100 Times but with Zero Reactions
-- Identifies popular posts (by view count) that have received no positive reactions/likes.
-- ----------------------------------------------------
SELECT 
    p.id as post_id,
    p.content,
    p.user_id as author_id,
    u.name as author_name,
    COUNT(CASE WHEN i.type = 'view' THEN 1 END) as view_count,
    COUNT(CASE WHEN i.type = 'reaction' THEN 1 END) as reaction_count
FROM posts p
JOIN users u ON p.user_id = u.id
LEFT JOIN interactions i ON p.id = i.post_id
GROUP BY p.id, p.content, p.user_id, u.name
HAVING 
    COUNT(CASE WHEN i.type = 'view' THEN 1 END) > 100
    AND COUNT(CASE WHEN i.type = 'reaction' THEN 1 END) = 0
ORDER BY view_count DESC;


-- ----------------------------------------------------
-- D4: Potential Spam Users Detection
-- Detects users suspected of spamming based on three indicators:
-- 1. Highly repetitive posting (posting exact identical content > 3 times).
-- 2. Excessive posting rate (> 50 posts in the last 24 hours).
-- 3. Excessive interaction rate (> 500 interactions in the last 24 hours).
-- ----------------------------------------------------
WITH repetitive_posters AS (
    SELECT 
        user_id,
        content,
        COUNT(*) as duplicate_count
    FROM posts
    GROUP BY user_id, content
    HAVING COUNT(*) > 3
),
excessive_posters AS (
    SELECT 
        user_id,
        COUNT(*) as post_count
    FROM posts
    WHERE created_at >= NOW() - INTERVAL '24 hours'
    GROUP BY user_id
    HAVING COUNT(*) > 50
),
excessive_interactors AS (
    SELECT 
        user_id,
        COUNT(*) as interaction_count
    FROM interactions
    WHERE created_at >= NOW() - INTERVAL '24 hours'
    GROUP BY user_id
    HAVING COUNT(*) > 500
)
SELECT DISTINCT 
    u.id as user_id,
    u.name,
    u.email,
    CASE 
        WHEN rp.user_id IS NOT NULL THEN 'Repetitive Content'
        WHEN ep.user_id IS NOT NULL THEN 'Excessive Posting Rate'
        WHEN ei.user_id IS NOT NULL THEN 'Excessive Interaction Rate'
        ELSE 'Suspicious Activity'
    END as spam_reason,
    COALESCE(rp.duplicate_count, 0) as repetitive_post_count,
    COALESCE(ep.post_count, 0) as posts_last_24h,
    COALESCE(ei.interaction_count, 0) as interactions_last_24h
FROM users u
LEFT JOIN repetitive_posters rp ON u.id = rp.user_id
LEFT JOIN excessive_posters ep ON u.id = ep.user_id
LEFT JOIN excessive_interactors ei ON u.id = ei.user_id
WHERE rp.user_id IS NOT NULL 
   OR ep.user_id IS NOT NULL 
   OR ei.user_id IS NOT NULL
ORDER BY user_id ASC;
