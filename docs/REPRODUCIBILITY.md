# Reproducibility and Deployment

This section can go into the research paper as the reproducibility/deployment subsection. It reports only what was
run and checked.

## 1. Software architecture

```
Browser ──HTTP──► frontend container (nginx, port 3000 → 80)
                    ├── serves the React production build
                    └── /api/* ──proxy──► backend container (FastAPI, port 8000)
                                            ├── Random Forest (benign vs attack)
                                            ├── HistGradientBoosting (8 categories)
                                            ├── confidence-gated recommendation engine (τ = 0.75)
                                            └── analyses saved as JSON in a Docker volume
```

The frontend and backend talk through a REST-style JSON API: `GET /api/health`, `POST /api/analyze` (CSV upload),
`GET /api/history` and `GET /api/analysis/{id}`. The models are the saved Phase 1 artefacts. The deployment does not
retrain them.

The project uses React + Vite and FastAPI instead of the Angular + Flask stack of the Lab 13 example. This follows the
lab exercise rule to keep the existing semester project. The DevOps steps are the same: local run → integration →
Docker → Compose → Git → GitHub → GitHub Actions CI. GitHub Pages deployment of the frontend was also added.

## 2. Technologies

| Technology | Version | Role |
|---|---|---|
| React + Vite (+ Tailwind, Recharts) | React 18.3, Vite 6.4 | Browser interface |
| Node.js | 22 | Builds the frontend |
| Python | 3.12 | Backend runtime |
| FastAPI + Uvicorn | from `backend/requirements.txt` | JSON API |
| scikit-learn | 1.6.0 (pinned; the models were saved with it) | Loads and runs the Phase 1 models |
| nginx | `stable-alpine` image | Serves the frontend build and proxies `/api` |
| Docker Engine / Docker Compose | 29.10.1 / v5.8.1 (development laptop) | Builds images and runs both services |
| Git / GitHub | Git 2.56 | Version control and remote repository |
| GitHub Actions | `ubuntu-latest` runners | CI (build, tests, Docker) and CD (GitHub Pages) |

## 3. Container configuration

| File | Purpose |
|---|---|
| `backend/Dockerfile` | `python:3.12-slim`. It installs `requirements.txt` (with a pip cache mount, a longer timeout and retries), copies only the 7 Phase 1 files the API loads plus 3 source files, and runs Uvicorn on port 8000. |
| `.dockerignore` (root) | Allow-list for the backend build context. Datasets, notebooks, `frontend/`, `node_modules`, `.git` and saved analyses are excluded. |
| `frontend/Dockerfile` | Two stages: `node:22-alpine` runs `npm ci` and `npm run build`, then `nginx:stable-alpine` serves `dist/`. |
| `frontend/nginx.conf` | Serves the app, forwards `/api/` to `http://backend:8000` on the Compose network, and allows 100 MB uploads. |
| `frontend/.dockerignore` | Excludes `node_modules`, `dist` and logs. |
| `compose.yaml` | Two services. `backend` exposes port 8000, has a health check on `/api/health` and stores analyses in the named volume `analyses`. `frontend` exposes port 3000 and starts only when the backend is healthy. |

The backend health check matters because the models take a few seconds to load. A container status of `Up` does not
mean the API is ready.

## 4. Repository and workflows

- Repository: https://github.com/Manahilasiff/devops (branch `main`)
- `.github/workflows/ci.yml` runs on every push and pull request to `main`. Its three jobs run in parallel:
  1. **Frontend build:** `npm ci` and `npm run build`.
  2. **Backend validation:** installs the requirements, imports the API, loads the models, and runs
     `backend/test_engine.py` (16 checks, including Random Forest accuracy and HGB macro-F1 on the 40K test set equal to
     Phase 1).
  3. **Docker:** `docker compose build`, then `docker compose up -d --wait`. It requests the page, `/api/health` and a
     200-row `/api/analyze` through the frontend container, then runs `docker compose down -v`.
- `.github/workflows/deploy.yml` runs only after CI succeeds for a push to `main`. It builds the frontend with base
  path `/devops/` and publishes it to GitHub Pages with the official Pages actions.
- Live frontend: https://manahilasiff.github.io/devops/

## 5. Verification evidence

| Check | Result |
|---|---|
| Local run without Docker (backend + Vite dev server) | Works. The 40K test file gives 38,420 playbook / 547 no action / 1,033 analyst review / 0 unsupported. |
| Backend tests (`python backend/test_engine.py`) | 16/16 passed. RF accuracy 0.996325 and HGB macro-F1 0.7234 equal Phase 1. |
| `docker compose build` (laptop) | Both images built: backend 675 MB, frontend 102 MB. |
| `docker compose up -d --wait` → `docker compose ps` | `nids-backend` Up (healthy) on 0.0.0.0:8000; `nids-frontend` Up on 0.0.0.0:3000. |
| Request/response through the containers | `/api/health`: models loaded. 200-row sample: 191 / 5 / 4 / 0. 40K test file: 38,420 / 547 / 1,033 / 0, with 1,020 low confidence and 13 model disagreement. These are identical to the non-Docker run. |
| GitHub Actions CI on commit `d515540` | CI run #1 passed (frontend build and backend validation). |
| GitHub Pages deployment of `d515540` | Deploy run #1 failed on the first attempt (Pages not enabled) and passed on the re-run. The site returns HTTP 200 and its JS and CSS assets load. |
| GitHub Actions CI on commit `b6520ad` (with the Docker job) | [CI run #2](https://github.com/Manahilasiff/devops/actions/runs/47795230583) passed. All three jobs were green: frontend build, backend validation, and Docker build plus smoke test. |
| GitHub Pages deployment of `b6520ad` | [Deploy run #2](https://github.com/Manahilasiff/devops/actions/runs/47795393180) started automatically after CI #2 and passed. |

## 6. Problems met and how they were solved

| Problem | Cause | Solution |
|---|---|---|
| `git` not recognised | Git was not installed on the laptop | Installed Git for Windows 2.56 and set the user name and email |
| Deploy failed: "Get Pages site failed … Not Found" | GitHub Pages was not enabled in the repository | Settings → Pages → Source: GitHub Actions, then re-ran the failed deployment |
| Live site showed "Cannot reach the backend" even though a backend was running | That backend process was started before the GitHub Pages origin was added to CORS | Restart the backend so it loads the updated `main.py` |
| Backend image build: `ReadTimeoutError` from files.pythonhosted.org | Slow internet connection during `pip install` | Added `--default-timeout=120 --retries 10` |
| Backend image build: "packages do not match the hashes" | A large package download was cut off and arrived incomplete | Added a BuildKit pip cache mount so completed downloads are kept between builds; the next build succeeded |
| Compose could not use port 8080 | Port 8080 is used by a Windows service (`AgentService`) | Mapped the frontend to port 3000 |
| Model loading depends on the library version | The models were pickled with scikit-learn 1.6.0 | Pinned `scikit-learn==1.6.0` in `requirements.txt` |

## 7. What this does and does not show

- A green CI run shows that, on a clean GitHub-hosted machine, the frontend builds, the backend tests pass, both Docker
  images build, and the containers start and answer real API requests.
- The backend tests show that the deployed models give the same test-set results as Phase 1. They do not show how
  well the models generalise to new networks. Phase 1 notes that the `IAT` feature makes the scores optimistic.
- GitHub Pages hosts only the static frontend. The Python backend is not publicly deployed. It runs locally, either
  directly or with Docker Compose.
- The Docker images are not pushed to a registry, and no production server is kept running.
