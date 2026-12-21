# ML service image. Build context: the project root, because the models are in research/phase1_outputs/
#   build   - installs the Python packages into a virtual environment
#   runtime - copies that environment, the 7 model files the service loads and the code
FROM python:3.12-slim AS build
COPY ml-service/requirements.txt /tmp/requirements.txt
# The cache mount keeps finished downloads when a slow connection interrupts the build.
RUN --mount=type=cache,target=/root/.cache/pip \
    python -m venv /venv && /venv/bin/pip install --default-timeout=120 --retries 10 -r /tmp/requirements.txt

FROM python:3.12-slim AS runtime
WORKDIR /app
ENV PATH=/venv/bin:$PATH PYTHONDONTWRITEBYTECODE=1 PYTHONUNBUFFERED=1 PHASE1_DIR=/app/phase1_outputs
COPY --from=build /venv /venv
COPY research/phase1_outputs/models/binary_random_forest.joblib \
     research/phase1_outputs/models/multiclass_histgradientboosting.joblib \
     research/phase1_outputs/models/preprocessing.joblib phase1_outputs/models/
COPY research/phase1_outputs/novelty/engine_config.joblib \
     research/phase1_outputs/novelty/recommendation_mapping.json phase1_outputs/novelty/
COPY research/phase1_outputs/results/model_comparison_binary.csv \
     research/phase1_outputs/results/model_comparison_multiclass.csv phase1_outputs/results/
COPY ml-service/main.py ml-service/engine.py ./
RUN useradd --system --no-create-home app
USER app
EXPOSE 8001
HEALTHCHECK --interval=5s --timeout=5s --retries=20 --start-period=15s \
    CMD python -c "import urllib.request; urllib.request.urlopen('http://127.0.0.1:8001/health')"
CMD ["uvicorn", "main:app", "--host", "0.0.0.0", "--port", "8001"]
