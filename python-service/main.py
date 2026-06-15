from fastapi import FastAPI, HTTPException
from pydantic import BaseModel
from typing import List, Dict, Any
from sentence_transformers import SentenceTransformer, util
import numpy as np
import logging

# Set up logging
logging.basicConfig(level=logging.INFO)
logger = logging.getLogger("ai-service")

app = FastAPI(title="Guised Up AI Embedding Service", version="1.0")

# Load model on startup
logger.info("Loading sentence-transformers/all-MiniLM-L6-v2 model...")
model = SentenceTransformer('all-MiniLM-L6-v2')
logger.info("Model loaded successfully.")

# Input Schemas
class EmbedRequest(BaseModel):
    text: str

class EmbedResponse(BaseModel):
    embedding: List[float]

class DocumentItem(BaseModel):
    id: Any
    text: str

class SearchRequest(BaseModel):
    query: str
    documents: List[DocumentItem]

class SearchResultItem(BaseModel):
    id: Any
    text: str
    similarity: float

class SearchResponse(BaseModel):
    results: List[SearchResultItem]

@app.post("/embed", response_model=EmbedResponse)
def embed_text(payload: EmbedRequest):
    """
    Generate a 384-dimensional vector embedding for the input text.
    """
    if not payload.text.strip():
        raise HTTPException(status_code=400, detail="Text content cannot be empty.")
    
    try:
        # Encode text to get embedding
        embedding = model.encode(payload.text, convert_to_numpy=True)
        # Convert numpy array to list of floats
        embedding_list = embedding.tolist()
        return EmbedResponse(embedding=embedding_list)
    except Exception as e:
        logger.error(f"Error generating embedding: {str(e)}")
        raise HTTPException(status_code=500, detail=f"Failed to generate embedding: {str(e)}")

@app.post("/search", response_model=SearchResponse)
def search_semantic(payload: SearchRequest):
    """
    Perform semantic similarity search on a list of candidate documents against a query.
    """
    if not payload.query.strip():
        raise HTTPException(status_code=400, detail="Query cannot be empty.")
    if not payload.documents:
        return SearchResponse(results=[])

    try:
        query_emb = model.encode(payload.query, convert_to_tensor=True)
        doc_texts = [doc.text for doc in payload.documents]
        doc_embs = model.encode(doc_texts, convert_to_tensor=True)

        # Compute cosine similarities between query and each document
        cos_scores = util.cos_sim(query_emb, doc_embs)[0]
        cos_scores_list = cos_scores.tolist()

        # Build results
        results = []
        for idx, doc in enumerate(payload.documents):
            results.append(SearchResultItem(
                id=doc.id,
                text=doc.text,
                similarity=float(cos_scores_list[idx])
            ))

        # Sort results by similarity descending
        results.sort(key=lambda x: x.similarity, reverse=True)

        return SearchResponse(results=results)
    except Exception as e:
        logger.error(f"Error performing search: {str(e)}")
        raise HTTPException(status_code=500, detail=f"Failed to perform semantic search: {str(e)}")

@app.get("/health")
def health_check():
    return {"status": "healthy", "model": "all-MiniLM-L6-v2"}
