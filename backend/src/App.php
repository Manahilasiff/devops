<?php

declare(strict_types=1);

namespace Nids;

/**
 * The REST API:
 *   GET  /api/health          API status, ML service status, model card
 *   POST /api/analyze         multipart CSV upload (field "file")
 *   GET  /api/history         summaries of saved analyses
 *   GET  /api/analysis/{id}   one saved analysis
 */
final class App
{
    public function __construct(
        private readonly Config $config,
        private readonly MlGateway $ml,
        private readonly AnalysisStore $store,
        private readonly CsvValidator $validator,
    ) {
    }

    public function handle(Request $request): Response
    {
        try {
            $response = $this->route($request);
        } catch (HttpException $e) {
            $response = new Response($e->getCode(), ['detail' => $e->getMessage()]);
        } catch (\Throwable $e) {
            error_log((string) $e);
            $response = new Response(500, ['detail' => 'Internal server error.']);
        }

        return $response->withHeaders($this->corsHeaders($request->origin));
    }

    private function route(Request $request): Response
    {
        if ($request->method === 'OPTIONS') {
            return new Response(204);      // CORS preflight
        }
        $id = preg_match('#\A/api/analysis/([^/]+)\z#', $request->path, $m) ? $m[1] : null;
        [$allowed, $action] = match (true) {
            $request->path === '/api/health' => ['GET', fn (): Response => $this->health()],
            $request->path === '/api/analyze' => ['POST', fn (): Response => $this->analyze($request)],
            $request->path === '/api/history' => ['GET', fn (): Response => new Response(200, $this->store->history())],
            $id !== null => ['GET', fn (): Response => $this->analysis($id)],
            default => throw new HttpException(404, 'Not found.'),
        };
        if ($request->method !== $allowed) {
            return new Response(405, ['detail' => "Use $allowed for this address."], ['Allow' => "$allowed, OPTIONS"]);
        }

        return $action();
    }

    private function health(): Response
    {
        $info = ['service' => 'php-api', 'php_version' => PHP_VERSION];
        try {
            return new Response(200, ['status' => 'ok'] + $info + $this->ml->health()
                + ['required_features' => $this->validator->features]);
        } catch (HttpException $e) {
            return new Response(503, ['status' => 'error'] + $info
                + ['artifacts_loaded' => false, 'detail' => $e->getMessage()]);
        }
    }

    private function analyze(Request $request): Response
    {
        $file = $request->file;
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        $limit = Config::MAX_UPLOAD_MB * 1024 * 1024;
        // PHP drops the whole form when it is over post_max_size, so the size is checked too.
        if (in_array($error, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
            || ($file === null && $request->contentLength > $limit)) {
            throw new HttpException(413, 'The file is larger than ' . Config::MAX_UPLOAD_MB . ' MB.');
        }
        if ($error === UPLOAD_ERR_NO_FILE) {
            throw new HttpException(400, 'No file was sent. Use the form field "file".');
        }
        if ($error !== UPLOAD_ERR_OK) {
            throw new HttpException(400, 'The upload was interrupted. Please try again.');
        }

        $filename = mb_scrub(basename(str_replace('\\', '/', (string) $file['name'])), 'UTF-8');
        $this->validator->validate($file['tmp_name'], $filename);
        $analysis = [
            'id' => bin2hex(random_bytes(16)),
            'filename' => $filename,
            'created_at' => gmdate('Y-m-d\TH:i:s\Z'),
            'status' => 'completed',
        ] + $this->ml->predict($file['tmp_name'], $filename);
        $this->store->save($analysis);

        return new Response(200, $analysis);
    }

    private function analysis(string $id): Response
    {
        return new Response(200, $this->store->find($id) ?? throw new HttpException(404, 'Analysis not found.'));
    }

    /** @return array<string, string> */
    private function corsHeaders(?string $origin): array
    {
        if ($origin === null || !in_array($origin, $this->config->allowedOrigins, true)) {
            return ['Vary' => 'Origin'];
        }

        return [
            'Vary' => 'Origin',
            'Access-Control-Allow-Origin' => $origin,
            'Access-Control-Allow-Methods' => 'GET, POST, OPTIONS',
            'Access-Control-Allow-Headers' => 'Content-Type',
            'Access-Control-Max-Age' => '600',
        ];
    }
}
