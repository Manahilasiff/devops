import { readFileSync } from "node:fs";
import { fileURLToPath } from "node:url";
import { expect, test } from "@playwright/test";

const API = process.env.API_URL || "http://localhost:8081";
const sample = (name) => fileURLToPath(new URL(`../../samples/${name}`, import.meta.url));

// Expected decisions for samples/sample_small.csv (200 rows), the same as the original Phase 2 web app.
const EXPECTED = { CATEGORY_PLAYBOOK: 191, NO_ACTION: 5, UNCERTAIN_REVIEW: 4, UNSUPPORTED_CATEGORY: 0 };

test("PHP API reaches the ML service and the Phase 1 models are loaded", async ({ request }) => {
  const res = await request.get(`${API}/api/health`);
  expect(res.status()).toBe(200);
  const health = await res.json();
  expect(health).toMatchObject({ status: "ok", service: "php-api", artifacts_loaded: true });
  expect(health.models.binary.accuracy).toBe(0.9963);
  expect(health.models.category.macro_f1).toBe(0.7234);
});

test("analysis through the PHP API gives the known result and is stored", async ({ request }) => {
  const res = await request.post(`${API}/api/analyze`, {
    multipart: { file: { name: "sample_small.csv", mimeType: "text/csv", buffer: readFileSync(sample("sample_small.csv")) } },
  });
  expect(res.status()).toBe(200);
  const analysis = await res.json();
  expect(analysis.summary.decision_counts).toEqual(EXPECTED);
  expect(await (await request.get(`${API}/api/analysis/${analysis.id}`)).json()).toEqual(analysis);
});

test("a browser page on the web origin can call the PHP API directly (CORS)", async ({ page }) => {
  await page.goto("/");
  const status = await page.evaluate((url) => fetch(url).then((r) => r.status), `${API}/api/history`);
  expect(status).toBe(200);
});

test("user uploads a CSV, reads the result and opens it from the history", async ({ page }) => {
  await page.goto("/analyze");
  await page.locator('input[type="file"]').setInputFiles(sample("sample_small.csv"));
  await expect(page.getByText("200 records")).toBeVisible();
  await page.getByRole("button", { name: "Analyse", exact: true }).click();

  await expect(page.getByRole("heading", { name: "Recommendations" })).toBeVisible();
  await expect(page.getByText("191 (95.5%)")).toBeVisible();

  await page.getByRole("link", { name: "History" }).click();
  await page.getByRole("cell", { name: "sample_small.csv" }).first().click();
  await expect(page).toHaveURL(/\/analysis\/[0-9a-f]{32}$/);
  await expect(page.getByRole("heading", { name: "Analyst review queue" })).toBeVisible();

  await page.getByRole("button", { name: "Report" }).click();
  await expect(page.getByText("IoT network traffic analysis report")).toBeVisible();
});

test("user sees which columns are missing in a wrong CSV", async ({ page }) => {
  await page.goto("/analyze");
  await page.locator('input[type="file"]').setInputFiles(sample("sample_missing_columns.csv"));
  await page.getByRole("button", { name: "Analyse", exact: true }).click();
  await expect(page.getByText("missing 2 of the 40 required feature columns: Rate, IAT")).toBeVisible();
});
