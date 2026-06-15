# Guised Up - Real Connections Feed

Guised Up is a full-stack social media application that ranks feeds dynamically using a combination of vector similarity (via PostgreSQL + pgvector), user relationship connection depth, post authenticity, and recency.

---

## 1. Project Overview

Guised Up delivers a personalized social feed where posts are ranked by:

- **Relationship depth** (40%) — interaction history with post authors
- **Semantic similarity** (30%) — cosine similarity to the viewer's interest profile
- **Authenticity score** (20%) — heuristic spam/quality detection
- **Recency** (10%) — exponential time decay

See `docs/TSD.md` for the full Technical Solution Document.

---

## 2. Architecture

```
React Native (Expo)  ──REST/Bearer──▶  Laravel API  ──HTTP──▶  FastAPI (embeddings)
                                           │
                                           ▼
                              PostgreSQL 16 + pgvector
```

| Layer | Technology |
|-------|------------|
| Frontend | React Native (Expo), TypeScript, React Query, Axios |
| Backend | Laravel 13, PHP 8.3, Sanctum, FeedRankingService |
| AI Service | Python FastAPI, sentence-transformers `all-MiniLM-L6-v2` |
| Database | PostgreSQL 16, pgvector HNSW index |

---

## 3. Environment Variables

Copy `backend/.env.example` to `backend/.env` and configure:

| Variable | Description | Example |
|----------|-------------|---------|
| `DB_CONNECTION` | Database driver | `pgsql` |
| `DB_HOST` | PostgreSQL host | `127.0.0.1` |
| `DB_PORT` | PostgreSQL port | `5432` |
| `DB_DATABASE` | Database name | `guisedup` |
| `DB_USERNAME` | DB user | `postgres` |
| `DB_PASSWORD` | DB password | `password` |
| `AI_SERVICE_URL` | FastAPI base URL | `http://localhost:8001` |
| `APP_KEY` | Laravel app key | Run `php artisan key:generate` |

Mobile API base URL: `mobile/src/api/client.ts` (default `http://localhost:8000/api`).

---

## 4. Database Setup

Start PostgreSQL 16 with pgvector:

```bash
docker run --name guisedup-postgres \
  -e POSTGRES_PASSWORD=password \
  -e POSTGRES_DB=guisedup \
  -p 5432:5432 \
  -d pgvector/pgvector:pg16
```

Run migrations and seed (requires FastAPI running for real embeddings):

```bash
cd backend
composer install
cp .env.example .env   # configure DB + AI_SERVICE_URL
php artisan key:generate
php artisan migrate --seed
```

Seeded data: **50+ users**, **500 posts**, **5000 interactions** across 10 topic categories.

---

## 5. Running Laravel

```bash
cd backend
php artisan serve --host=0.0.0.0 --port=8000
```

API base URL: `http://localhost:8000/api`

---

## 6. Running FastAPI

```bash
cd python-service
python3 -m venv ~/guisedup_venv
~/guisedup_venv/bin/pip install -r requirements.txt
~/guisedup_venv/bin/python3 -m uvicorn main:app --host 0.0.0.0 --port 8001
```

Health check: `GET http://localhost:8001/health`

---

## 7. Running React Native

```bash
cd mobile
npm install
npm start
```

Press `w` for web, `a` for Android emulator, `i` for iOS simulator.

---

## 8. Running Tests

```bash
cd backend
./vendor/bin/phpunit
```

Requires PostgreSQL running with database `guisedup`.

---

## 9. API Examples

### Register

```bash
curl -X POST http://localhost:8000/api/register \
  -H "Content-Type: application/json" \
  -d '{"name":"Demo User","email":"demo@test.com","password":"secret123"}'
```

### Login

```bash
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"user1@test.com","password":"password"}'
```

### Create Post

```bash
curl -X POST http://localhost:8000/api/posts \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"content":"My travel story from Rome was unforgettable!","image_url":"https://picsum.photos/600/400"}'
```

### Ranked Feed (page 1, 20 items)

```bash
curl http://localhost:8000/api/feed?page=1 \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### Semantic Search (top 10)

```bash
curl "http://localhost:8000/api/search?q=travel%20stories" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### Log Interaction

```bash
curl -X POST http://localhost:8000/api/interactions \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"post_id":1,"type":"reaction"}'
```

---

## 10. API Reference

| Endpoint | Method | Description | Auth Required |
| --- | --- | --- | --- |
| `/api/register` | `POST` | Create a user, returns Bearer token | No |
| `/api/login` | `POST` | Authenticate credentials, returns token | No |
| `/api/logout` | `POST` | Invalidate current token | Yes |
| `/api/me` | `GET` | Get authenticated user profile | Yes |
| `/api/posts` | `POST` | Create a new post | Yes |
| `/api/interactions` | `POST` | Log `view`, `reaction`, or `reply` | Yes |
| `/api/feed` | `GET` | Retrieve paginated ranked feed (20/page) | Yes |
| `/api/search` | `GET` | Semantic vector cosine search (top 10) | Yes |

---

## 11. Directory Structure

- `/backend` — Laravel API backend
- `/python-service` — FastAPI embedding service
- `/mobile` — React Native (Expo) frontend
- `/docs` — Technical Solution Document (`TSD.md`)
- `/sql` — Analytical SQL queries (D1–D4)
