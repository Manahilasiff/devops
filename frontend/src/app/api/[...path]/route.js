// Forwards /api/* to the PHP API, so in Docker and on EC2 the browser needs only one address.
// API_INTERNAL_URL is read when the server runs, not when the image is built.
export const dynamic = "force-dynamic";

async function forward(request) {
  const base = (process.env.API_INTERNAL_URL || "http://127.0.0.1:8081").replace(/\/$/, "");
  const { pathname, search } = new URL(request.url);
  const headers = new Headers();
  for (const name of ["content-type", "accept"]) {
    const value = request.headers.get(name);
    if (value) headers.set(name, value);
  }
  try {
    const upstream = await fetch(base + pathname + search, {
      method: request.method,
      headers,
      body: request.method === "GET" ? undefined : request.body,
      duplex: "half", // stream the upload instead of keeping it in memory
      cache: "no-store",
    });
    return new Response(upstream.body, {
      status: upstream.status,
      headers: { "content-type": upstream.headers.get("content-type") || "application/json" },
    });
  } catch (error) {
    console.error("PHP API not reachable:", error.cause?.code || error.message);
    return Response.json({ detail: "The PHP API is not reachable." }, { status: 502 });
  }
}

export { forward as GET, forward as POST };
