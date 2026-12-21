import assert from "node:assert/strict";
import { afterEach, test } from "node:test";
import { getHistory, analyzeFile } from "../src/lib/api.js";
import { mitigationUrl, num, pct, records, share, techniqueUrl } from "../src/lib/format.js";

const realFetch = globalThis.fetch;
afterEach(() => {
  globalThis.fetch = realFetch;
});

test("numbers are formatted for the dashboard", () => {
  assert.equal(num(38420), "38,420");
  assert.equal(num(undefined), "0");
  assert.equal(pct(0.99633, 2), "99.63%");
  assert.equal(share(1, 4), "25.0%");
  assert.equal(share(1, 0), "0%");
  assert.equal(records(1), "1 record");
});

test("MITRE ATT&CK links", () => {
  assert.equal(techniqueUrl("T1498.001"), "https://attack.mitre.org/techniques/T1498/001/");
  assert.equal(mitigationUrl("M1037"), "https://attack.mitre.org/mitigations/M1037/");
});

test("uploads go to /api/analyze as form data", async () => {
  let call;
  globalThis.fetch = async (url, options) => {
    call = { url, options };
    return Response.json({ id: "x" });
  };
  await analyzeFile(new File(["a,b"], "traffic.csv"));
  assert.equal(call.url, "/api/analyze");
  assert.equal(call.options.method, "POST");
  assert.equal(call.options.body.get("file").name, "traffic.csv");
});

test("API error messages reach the user", async () => {
  globalThis.fetch = async () => Response.json({ detail: "The uploaded file is empty." }, { status: 400 });
  await assert.rejects(getHistory(), /The uploaded file is empty/);
  globalThis.fetch = async () => new Response("<html>", { status: 502, statusText: "Bad Gateway" });
  await assert.rejects(getHistory(), /502 Bad Gateway/);
  globalThis.fetch = async () => {
    throw new TypeError("network");
  };
  await assert.rejects(getHistory(), /Cannot reach the API/);
});
