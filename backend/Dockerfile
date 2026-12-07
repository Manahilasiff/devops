# Backend image: FastAPI + the saved Phase 1 models.
# Build context is the project root (see compose.yaml), because the API needs files from phase1_outputs/.
FROM python:3.12-slim

WORKDIR /app
ENV PYTHONDONTWRITEBYTECODE=1 \
    PYTHONUNBUFFERED=1

# 1) Python packages first, so this layer is cached when only the code changes.
#    scikit-learn is pinned to 1.6.0, the version the models were saved with.
COPY backend/requirements.txt backend/requirements.txt
#    The pip cache mount keeps downloaded packages between builds (it is not part of the image), so on a slow or
#    unstable connection a re-run only downloads what is still missing. Longer timeout and retries for the same reason.
RUN --mount=type=cache,target=/root/.cache/pip \
    pip install --default-timeout=120 --retries 10 -r backend/requirements.txt

# 2) Only the Phase 1 files the API loads (engine.py -> ARTIFACT_FILES). Nothing is retrained.
COPY phase1_outputs/models/binary_random_forest.joblib \
     phase1_outputs/models/multiclass_histgradientboosting.joblib \
     phase1_outputs/models/preprocessing.joblib \
     phase1_outputs/models/
COPY phase1_outputs/novelty/engine_config.joblib \
     phase1_outputs/novelty/recommendation_mapping.json \
     phase1_outputs/novelty/
COPY phase1_outputs/results/model_comparison_binary.csv \
     phase1_outputs/results/model_comparison_multiclass.csv \
     phase1_outputs/results/

# 3) The API code.
COPY backend/main.py backend/engine.py backend/storage.py backend/

EXPOSE 8000
CMD ["python", "-m", "uvicorn", "main:app", "--app-dir", "backend", "--host", "0.0.0.0", "--port", "8000"]
