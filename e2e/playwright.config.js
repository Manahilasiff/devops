import { defineConfig } from "@playwright/test";

// Tests the running Compose stack: start it first with `docker compose up -d --build --wait`.
export default defineConfig({
  testDir: "tests",
  workers: 1,
  timeout: 60_000,
  forbidOnly: !!process.env.CI,
  reporter: process.env.CI ? [["list"], ["html", { open: "never" }]] : "list",
  use: {
    baseURL: process.env.WEB_URL || "http://localhost:3001",
    channel: process.env.CI ? undefined : "chrome", // locally use the installed Chrome
    screenshot: "only-on-failure",
    trace: "retain-on-failure",
  },
});
