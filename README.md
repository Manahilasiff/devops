# IoT intrusion detection: from research to deployment

Capstone project. A CSV of network traffic goes in. Two trained models decide whether each traffic window is an attack and which kind, and a recommendation engine suggests defensive steps, or sends the window to an analyst when the model is not sure.

```
browser -> frontend (Next.js) -> backend (PHP REST API) -> ml-service (Python + trained models)
```

## Run it

You need Docker. From this folder:

```bash
docker compose up -d --build --wait
```

Open http://localhost:3001, go to Analyze and upload `samples/sample_small.csv`. The result must be 191 playbook, 5 no action and 4 analyst review. Stop with `docker compose down` (add `-v` to also delete the saved analyses).

## Where each capstone step is

| Step | Files |
|---|---|
| 1. Research and dataset | `research/` (notebook, trained models, result tables, train and test CSV) |
| 2. Multi-tech stack | `backend/` (PHP API), `frontend/` (Next.js), `ml-service/` (Python) |
| 3. Git and GitHub | `.gitignore`, `.gitattributes`, `.env.example` |
| 4. Decoupled and E2E CI | `.github/workflows/backend-ci.yml`, `frontend-ci.yml`, `integration-e2e.yml` |
| 5. Docker and Compose | a `Dockerfile` in each service, `.dockerignore` files, `compose.yaml` |
| 6. AWS EC2 | `deploy/ec2-setup.sh`, [docs/DEPLOY_EC2.md](docs/DEPLOY_EC2.md) |
| 7. Ansible | `ansible/inventory.ini`, `ansible/install_monitoring.yml` |
| 8. LaTeX paper | `paper/main.tex`, `paper/main.pdf` |

## Baseline and novel model

The baseline is the set of five algorithms from the CICIoT2023 paper (Neto et al., *Sensors*, 2023). Random Forest is the best of them and is used here for benign or attack (accuracy 0.9963, macro-F1 0.960).

The novel part is the confidence-gated recommendation engine on top of a gradient boosting classifier for eight categories (macro-F1 0.723). If the confidence is below 0.75, or the two models disagree, no category advice is given and an analyst gets the window. On the 40,000 test windows this cuts wrong-category advice on attack windows from 0.502% to 0.031%. The cost: 41% of benign windows go to an analyst.

The `IAT` feature identifies the capture session, so scores on a different network would probably be lower. The paper gives the numbers.

## REST API

| Request | Purpose |
|---|---|
| `GET /api/health` | API and ML service status, model results, required columns |
| `POST /api/analyze` | CSV upload in the form field `file`, at most 100 MB |
| `GET /api/history` | Saved analyses, newest first |
| `GET /api/analysis/{id}` | One saved analysis |

Errors have the form `{"detail": "..."}`. Browsers may call the API from the addresses in `CORS_ALLOWED_ORIGINS`. In Docker the web app forwards `/api/*` itself, so the browser needs one address only.

Ports and allowed origins can be changed in `.env` (copy `.env.example`).

## Tests

```bash
docker build --target test backend              # PHP syntax and 15 PHPUnit tests
python ml-service/tests/test_engine.py          # 18 checks, results must equal the notebook
cd frontend && npm ci && npm run lint && npm test && npm run build
cd e2e && npm ci && npm test                    # needs the running stack
```

The Python check needs `pip install -r ml-service/requirements.txt`. The E2E tests use the installed Chrome on a laptop and Playwright's Chromium in CI.

## Local frontend development with CORS

Start only the API with `docker compose up -d --wait backend`, stop the `frontend` container if it is running, then:

```bash
cd frontend && npm ci && npm run dev
```

The page on port 3001 now calls the PHP API on port 8081 directly. That is a cross-origin call, so it works only because the API allows this origin.

## Ansible

```bash
docker compose run --rm --build ansible
```

Ansible does not run on Windows, so it has its own container. The playbook reads the three containers from `inventory.ini`, installs curl, htop, procps and sysstat, and checks each service from inside. To show that it is idempotent (the second run changes nothing):

```bash
docker compose run --rm ansible sh verify_idempotence.sh
```

The packages live in the running containers. Run the playbook again after `docker compose up --build` replaces them.
