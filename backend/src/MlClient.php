<?php

declare(strict_types=1);

namespace Nids;

/** HTTP client for the internal Python ML service. */
final class MlClient implements MlGateway
{
    public function __construct(private readonly string $baseUrl)
    {
    }

    public function health(): array
    {
        return $this->send('/health', [CURLOPT_TIMEOUT => 5]);
    }

    public function predict(string $csvPath, string $filename): array
    {
        return $this->send('/predict', [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => ['file' => new \CURLFile($csvPath, 'text/csv', $filename)],
            CURLOPT_TIMEOUT => 300,
        ]);
    }

    /**
     * @param array<int, mixed> $options
     * @return array<string, mixed>
     */
    private function send(string $path, array $options): array
    {
        $curl = curl_init($this->baseUrl . $path);
        curl_setopt_array($curl, $options + [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 3]);
        $raw = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);

        if ($raw === false) {
            error_log('ML service: ' . curl_error($curl));
            throw new HttpException(503, 'The ML service is not reachable. Please try again in a moment.');
        }
        $body = json_decode((string) $raw, true);
        if ($status === 200 && is_array($body)) {
            return $body;
        }
        $detail = is_array($body) && is_string($body['detail'] ?? null) ? $body['detail'] : null;
        if ($status === 400 && $detail !== null) {
            throw new HttpException(400, $detail);      // a problem with the user's file
        }
        error_log("ML service answered $status on $path: " . substr((string) $raw, 0, 500));
        throw new HttpException(502, $detail ?? 'The ML service failed to analyse the file.');
    }
}
