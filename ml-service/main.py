"""
Internal ML service. The browser never calls it: the PHP API validates the upload and forwards it here.

Run from the project folder:
    python -m uvicorn main:app --app-dir ml-service --port 8001
"""
import io

import pandas as pd
from fastapi import FastAPI, File, HTTPException, UploadFile

import engine

app = FastAPI(title="NIDS ML service (internal)", version="2.0")


@app.get("/health")
def health():
    """Whether every Phase 1 artefact loaded, plus the model information card."""
    if engine.ART is None:
        raise HTTPException(503, f"Models are not available: {engine.LOAD_ERROR}")
    return {"artifacts_loaded": True, "models": engine.model_info()}


@app.post("/predict")
def predict(file: UploadFile = File(...)):
    """Run both models and the recommendation engine on one CSV. Nothing is stored here."""
    if engine.ART is None:
        raise HTTPException(503, f"Models are not available: {engine.LOAD_ERROR}")
    try:
        df = pd.read_csv(io.BytesIO(file.file.read()), low_memory=False)
    except Exception as exc:  # malformed CSV
        raise HTTPException(400, f"The file could not be read as CSV ({type(exc).__name__}: {exc}).")
    try:
        return engine.analyze(df)
    except engine.ValidationError as exc:
        raise HTTPException(400, str(exc))
