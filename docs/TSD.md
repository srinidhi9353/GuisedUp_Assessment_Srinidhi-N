# Guised Up: Technical Solution Document (TSD)

## 1. Problem Understanding

Social feeds often rank content purely by recency or engagement counts, which fails to capture **relationship strength**, **semantic relevance**, and **content quality**. Guised Up addresses this by building a personalized feed that combines:

- **Relationship depth** — how often a viewer has interacted with a post author
- **Semantic similarity** — cosine similarity between a post embedding and the viewer's interest profile (average of embeddings from posts they interacted with)
- **Authenticity score** — heuristic spam/low-quality detection on post text
- **Recency decay** — exponential time decay so fresh content remains visible

The system must support user authentication, post creation with AI-generated embeddings, semantic search, interaction logging, and a React Native client with infinite-scroll feed UX.

---

## 2. Project Overview & Objectives
**Guised Up** is a full-stack social media application featuring a real connections feed ranked dynamically using vector embeddings (via PostgreSQL + pgvector) and relationship interaction history. The objective is to build a high-performance system that combines relationship history, AI-powered semantic user interest profiles, heuristic post authenticity, and recency decay to deliver a highly customized feed experience.

---

## 2. System Architecture

The following diagram illustrates the relationship between the components:

```mermaid
graph TD
    subgraph Client Layer
        Mobile[React Native Expo App]
    end

    subgraph Application Server Layer
        Laravel[Laravel 12 API Backend]
    end

    subgraph AI Service Layer
        FastAPI[FastAPI AI Service]
        STModel[Sentence-Transformers all-MiniLM-L6-v2]
        FastAPI --> STModel
    end

    subgraph Storage Layer
        PostgreSQL[(PostgreSQL + pgvector)]
    end

    Mobile -- REST Requests / Auth --> Laravel
    Laravel -- Fetch Embeddings (POST /embed) --> FastAPI
    Laravel -- Query & Feed Ranking --> PostgreSQL
```

### Flow of Post Creation
1. User publishes post via **React Native App**.
2. **Laravel Backend** intercepts the request and calculates the heuristic **Authenticity Score**.
3. Laravel concurrently calls the **FastAPI Service** via HTTP to compute the 384-dimensional vector embedding for the content.
4. Laravel stores the post content, authenticity score, and the vector embedding directly in **PostgreSQL**.

### Flow of Feed Retrieval
1. User requests feed via **React Native App**.
2. **Laravel Backend** triggers a Postgres query containing:
   - CTE to query the authenticated user's **User Interest Profile** (averaged vector of post embeddings the user has interacted with).
   - Joins on the **interactions** table to evaluate the connection weight (depth of interaction) with post authors.
   - Computes recency decay score dynamically.
3. The items are ranked dynamically by the database and returned paginated.

---

## 3. Database Schema Design

We leverage **PostgreSQL 16** with the **pgvector** extension. This allows storing dense vector embeddings and performing high-speed vector cosine similarity queries in the database.

### 3.1 Entity Relationship diagram

```mermaid
erDiagram
    USERS {
        bigint id PK
        string name
        string email UK
        timestamp email_verified_at
        string password
        string remember_token
        timestamp created_at
        timestamp updated_at
    }
    POSTS {
        bigint id PK
        bigint user_id FK
        text content
        string image_url
        double authenticity_score
        vector embedding
        timestamp created_at
        timestamp updated_at
    }
    INTERACTIONS {
        bigint id PK
        bigint user_id FK
        bigint post_id FK
        string type
        timestamp created_at
        timestamp updated_at
    }
    
    USERS ||--o{ POSTS : "creates"
    USERS ||--o{ INTERACTIONS : "performs"
    POSTS ||--o{ INTERACTIONS : "receives"
```

### 3.2 Indexing Strategy
- `posts(user_id)` and `interactions(user_id)`: Standard B-Tree indexes for fast join resolution.
- `posts(created_at)`: B-Tree index for recency filtering and pagination fallbacks.
- **HNSW Index on posts(embedding)**:
  ```sql
  CREATE INDEX posts_embedding_cosine_idx ON posts USING hnsw (embedding vector_cosine_ops);
  ```
  *Tradeoff*: HNSW provides high recall and extremely fast query speeds compared to IVFFlat, though it has slightly slower build times and higher memory footprint.

---

## 4. Authentication Strategy

Authentication uses **Laravel Sanctum** token-based API auth:

| Endpoint | Auth | Description |
|----------|------|-------------|
| `POST /api/register` | Public | Creates user, returns Bearer token |
| `POST /api/login` | Public | Validates credentials, returns Bearer token |
| `POST /api/logout` | Protected | Revokes current access token |
| `GET /api/me` | Protected | Returns authenticated user profile |
| All other endpoints | Protected | Require `Authorization: Bearer <token>` |

**Design decisions:**
- Sanctum personal access tokens stored in `personal_access_tokens` table
- Passwords hashed with bcrypt; never returned in API responses
- Protected routes use `auth:sanctum` middleware with JSON 401 responses (no redirects)
- API rate limiting: 120 requests/minute per user or IP via `throttle:api`
- Mass assignment protection via Eloquent `$fillable` / PHP 8 `#[Fillable]` attributes

---

## 5. Backend API Specifications

All endpoints require standard Sanctum authentication via HTTP headers (`Authorization: Bearer <token>`) except registration and login.

### 5.1 Authentication Endpoints
- `POST /api/register`: Registers a new user. Returns a bearer token and user object.
- `POST /api/login`: Validates credentials and returns a bearer token.
- `POST /api/logout`: Revokes the current bearer token.
- `GET /api/me`: Returns the authenticated user's profile info.

### 5.2 Core Features Endpoints
- `POST /api/posts`: Creates a new post. Triggers FastAPI vector generation and authenticity scoring.
- `POST /api/interactions`: Creates an interaction log. Accepted types: `view` (weight=1), `reaction` (weight=2), `reply` (weight=3).
- `GET /api/feed`: Returns the ranked and paginated feed (20 items/page).
- `GET /api/search?q=<query>`: Performs a semantic cosine similarity search returning the nearest top 10 items.

---

## 6. Vector Database Choice & Embedding Strategy

### 6.1 Why PostgreSQL + pgvector (not a dedicated vector DB)

| Option | Pros | Cons | Decision |
|--------|------|------|----------|
| **pgvector in PostgreSQL** | Single database; ACID transactions; joins with users/posts/interactions; mature ops | Vector index RAM cost at very large scale | **Selected** |
| Pinecone / Weaviate | Purpose-built ANN search | Extra infra; cross-DB consistency complexity | Rejected for MVP |
| In-memory search | Simple | Not durable; doesn't scale horizontally | Rejected |

**Justification:** Posts, interactions, and embeddings share transactional boundaries (create post → store embedding atomically). pgvector's HNSW index with `vector_cosine_ops` provides sub-100ms similarity search at assessment scale (~500 posts) while keeping the stack simple.

### 6.2 Embedding Strategy

- **Model:** `sentence-transformers/all-MiniLM-L6-v2` (384 dimensions, CPU-friendly)
- **Post creation:** Laravel calls FastAPI `POST /embed`, stores vector in `posts.embedding`
- **User interest profile:** Computed at query time as `avg(post.embedding)` over posts the user interacted with
- **Search:** Query text embedded via FastAPI; pgvector `<=>` cosine distance operator; top 10 results
- **Fallback:** Seeder generates normalized random vectors if FastAPI is unavailable during seed

---

## 7. AI & Embedding Service

The AI service is built using **Python FastAPI** and runs the lightweight model `all-MiniLM-L6-v2` from sentence-transformers, generating dense `384` dimensional floats.

### Endpoints
- `POST /embed`:
  - Input: `{"text": "Sample text"}`
  - Output: `{"embedding": [0.012, -0.042, ..., 0.098]}`
- `POST /search`:
  - Input: `{"query": "text", "candidates": ["candidate1", "candidate2"]}`
  - Output: Ranked candidates with cosine scores.

---

## 8. Feed Ranking Engine

The ranking engine combines four distinct signals using the following formula:

$$\text{Score} = 0.40 \times C_{\text{depth}} + 0.30 \times S_{\text{similarity}} + 0.20 \times A_{\text{authenticity}} + 0.10 \times R_{\text{recency}}$$

### 8.1 Signals Explained

1. **Connection Depth ($C_{\text{depth}}$)**:
   - Measures interaction history between the viewer and the post author.
   - Interaction weights: `reply` = 3, `reaction` = 2, `view` = 1.
   - Normalized using an exponential saturation formula: 
     $$C_{\text{depth}} = 1 - e^{-0.1 \times \text{raw\_depth}}$$
     This normalizes any integer value to $[0, 1)$ while rewarding early interactions highly but flattening out for extremely high frequencies.

2. **Semantic Similarity ($S_{\text{similarity}}$)**:
   - User Interest Profile Embedding is calculated as the average vector of all post embeddings the user has interacted with (views, reactions, replies).
   - Semantic similarity is computed as the cosine similarity between the post's embedding and the User Interest Profile embedding:
     $$S_{\text{similarity}} = 1.0 - (\text{post\_embedding} \Leftrightarrow \text{user\_profile\_embedding})$$
   - If the user has zero interactions, it defaults to a neutral score of `0.5`.

3. **Authenticity Score ($A_{\text{authenticity}}$)**:
   - Evaluated using a custom heuristic calculator in the Laravel backend:
     - Starts at `1.0` (fully authentic).
     - Caps-lock ratio penalty: Deducts `0.5 * ratio` if uppercase letters dominate.
     - Punctuation spam penalty: Deducts `0.1` per occurrence of repetitive symbols (e.g. `!!!`, `???`).
     - Spam keyword penalty: Deducts `0.2` per matching word (e.g. "free", "win", "click here", "guaranteed").
     - Score is bounded between `0.0` and `1.0`.

4. **Recency Score ($R_{\text{recency}}$)**:
   - Dynamic exponential decay based on the age of the post in hours:
     $$R_{\text{recency}} = e^{-0.01 \times \text{age\_in\_hours}}$$

---

## 9. Scalability & Technical Tradeoffs

### 9.1 Real-Time DB Computations vs Pre-Computed Feeds
- **Current Approach**: Live dynamic execution of SQL with CTEs and cosine similarity during requests.
- **Pros**: Highly dynamic; changes in relationship depth and user profile are immediately reflected.
- **Cons**: Scale bottleneck. As users and posts grow, joining, averaging vectors, and sorting becomes CPU-heavy.
- **Recommendation for Production**:
  - Pre-compute the User Interest Profile vector asynchronously using Laravel queues whenever a user creates interactions.
  - Cache user profiles and write ranked feeds periodically to Redis for top active users. Use live query fallbacks only for less active users.

### 9.2 Vector Search Partitioning & Memory limits
- High-dimension indexes like HNSW reside fully in RAM for best performance. A dataset of 10M posts with 384 dimensions requires roughly:
  $$\text{RAM} \approx 10,000,000 \times 384 \times 4 \text{ bytes} \approx 15.36 \text{ GB}$$ (just for vector storage, plus indexing overhead of 1.5-2x).
- Standard database hosts must be provisioned with sufficient memory. To scale further, the posts can be partitioned by time (e.g. monthly tables), only indexing the last 3 months of vectors since older posts have very low recency scores.

---

## 10. AI Tooling Usage

During development, AI-assisted tooling was used to accelerate implementation while all architectural decisions, ranking formulas, and code were reviewed manually:

| Tool | Usage |
|------|-------|
| **Cursor IDE + Composer** | Code generation, refactoring, test writing, documentation |
| **Sentence Transformers** | Local embedding model (not a cloud LLM) |
| **FastAPI auto-docs** | OpenAPI schema generation for `/embed` and `/search` |

**Human decisions retained:** Feed ranking weights (0.40/0.30/0.20/0.10), authenticity heuristics, database schema, HNSW index choice, and API contract design.

---

## 11. Future Roadmap
1. **Dynamic Decay Tuning**: Implement machine learning to dynamically tune coefficient weights (e.g. 0.40, 0.30) based on user click-through rates (CTR).
2. **Image Embeddings**: Integrate multimodal models (like CLIP) in the Python service to compute image embeddings and rank based on image interests as well.
3. **Queue-based Embedding Generation**: Prevent HTTP request overhead during post creation by computing embeddings asynchronously via Laravel queue jobs and notify clients via WebSockets when posts are fully processed.
