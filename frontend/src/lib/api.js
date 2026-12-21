// Where the PHP REST API is.
//   - Docker / EC2: NEXT_PUBLIC_API_BASE_URL is empty -> /api/* on this site, forwarded by app/api/[...path]/route.js
//   - local development: http://localhost:8081 -> the browser calls PHP directly, which needs CORS
const API_BASE = (process.env.NEXT_PUBLIC_API_BASE_URL || "").replace(/\/$/, "");

async function request(path, options) {
  let res;
  try {
    res = await fetch(API_BASE + path, options);
  } catch {
    throw new Error(`Cannot reach the API${API_BASE ? ` at ${API_BASE}` : ""}. Is it running?`);
  }
  let body = null;
  try {
    body = await res.json();
  } catch {
    /* non-JSON response */
  }
  if (!res.ok) {
    throw new Error(typeof body?.detail === "string" ? body.detail : `${res.status} ${res.statusText}`);
  }
  return body;
}

export const getHealth = () => request("/api/health");
export const getHistory = () => request("/api/history");
export const getAnalysis = (id) => request(`/api/analysis/${id}`);

export function analyzeFile(file) {
  const form = new FormData();
  form.append("file", file);
  return request("/api/analyze", { method: "POST", body: form });
}
