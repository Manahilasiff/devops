<?php

declare(strict_types=1);

namespace Nids\Tests;

use Nids\AnalysisStore;
use Nids\App;
use Nids\Config;
use Nids\CsvValidator;
use Nids\HttpException;
use Nids\MlGateway;
use Nids\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Tests the API logic alone. The ML service is a stub here; the real one is covered by the E2E workflow. */
final class AppTest extends TestCase
{
    private const ORIGIN = 'http://localhost:3001';
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/nids-' . bin2hex(random_bytes(6));
        mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob("{$this->dir}/*") ?: []);
        rmdir($this->dir);
    }

    public function testHealthReportsTheModelCard(): void
    {
        $response = $this->app()->handle(new Request('GET', '/api/health'));

        self::assertSame(200, $response->status);
        self::assertTrue($response->body['artifacts_loaded']);
        self::assertCount(40, $response->body['required_features']);
    }

    public function testHealthIs503WhenTheMlServiceIsDown(): void
    {
        $response = $this->app(new HttpException(503, 'down'))->handle(new Request('GET', '/api/health'));

        self::assertSame(503, $response->status);
        self::assertFalse($response->body['artifacts_loaded']);
    }

    public function testAnalysisIsSavedAndListed(): void
    {
        $app = $this->app();
        $created = $app->handle($this->upload($this->csv()));
        self::assertSame(200, $created->status);
        self::assertMatchesRegularExpression('/\A[0-9a-f]{32}\z/', $created->body['id']);

        $loaded = $app->handle(new Request('GET', '/api/analysis/' . $created->body['id']));
        self::assertEquals($created->body, $loaded->body);

        $history = $app->handle(new Request('GET', '/api/history'))->body;
        self::assertCount(1, $history);
        self::assertSame(['traffic.csv', 1, 1], [$history[0]['filename'], $history[0]['total_records'], $history[0]['malicious']]);
    }

    public function testMlFailureIsReportedAndNothingIsSaved(): void
    {
        $app = $this->app(new HttpException(503, 'down'));

        self::assertSame(503, $app->handle($this->upload($this->csv()))->status);
        self::assertSame([], $app->handle(new Request('GET', '/api/history'))->body);
    }

    /** @return iterable<string, array{string, string, int, string}> */
    public static function badUploads(): iterable
    {
        $header = implode(',', self::features());
        yield 'wrong extension' => ['traffic.txt', "$header\n1", 400, '.csv'];
        yield 'empty file' => ['traffic.csv', '', 400, 'empty'];
        yield 'missing columns' => ['traffic.csv', "Rate,IAT\n1,2\n", 400, 'missing 38 of the 40'];
        yield 'header only' => ['traffic.csv', "$header\n", 400, 'no data rows'];
    }

    #[DataProvider('badUploads')]
    public function testBadUploadsAreRejected(string $name, string $content, int $status, string $message): void
    {
        $response = $this->app()->handle($this->upload($content, $name));

        self::assertSame($status, $response->status);
        self::assertStringContainsString($message, $response->body['detail']);
    }

    public function testHeaderWithBomAndSpacesIsAccepted(): void
    {
        $csv = "\xEF\xBB\xBF" . implode(' , ', self::features()) . "\n" . implode(',', array_fill(0, 40, '0')) . "\n";

        self::assertSame(200, $this->app()->handle($this->upload($csv))->status);
    }

    public function testMissingAndOversizedUploads(): void
    {
        $app = $this->app();
        $tooBig = ['name' => 'a.csv', 'tmp_name' => '', 'error' => UPLOAD_ERR_INI_SIZE];

        self::assertSame(400, $app->handle(new Request('POST', '/api/analyze'))->status);
        self::assertSame(413, $app->handle(new Request('POST', '/api/analyze', file: $tooBig))->status);
        self::assertSame(413, $app->handle(new Request('POST', '/api/analyze', contentLength: 200 * 1024 * 1024))->status);
    }

    public function testCorsAllowsOnlyConfiguredOrigins(): void
    {
        $app = $this->app();
        $preflight = $app->handle(new Request('OPTIONS', '/api/analyze', self::ORIGIN));
        self::assertSame(204, $preflight->status);
        self::assertSame(self::ORIGIN, $preflight->headers['Access-Control-Allow-Origin']);

        $other = $app->handle(new Request('GET', '/api/history', 'https://evil.example'));
        self::assertArrayNotHasKey('Access-Control-Allow-Origin', $other->headers);
    }

    /** @return iterable<string, array{string, string, int}> */
    public static function badRequests(): iterable
    {
        yield 'unknown path' => ['GET', '/api/nope', 404];
        yield 'unknown id' => ['GET', '/api/analysis/' . str_repeat('a', 32), 404];
        yield 'path traversal' => ['GET', '/api/analysis/..%2F..%2Fetc', 404];
        yield 'wrong method' => ['GET', '/api/analyze', 405];
    }

    #[DataProvider('badRequests')]
    public function testBadRequests(string $method, string $path, int $status): void
    {
        self::assertSame($status, $this->app()->handle(new Request($method, $path))->status);
    }

    private function app(?HttpException $mlError = null): App
    {
        $ml = new class ($mlError) implements MlGateway {
            public function __construct(private readonly ?HttpException $error)
            {
            }

            public function health(): array
            {
                return $this->error ? throw $this->error : ['artifacts_loaded' => true, 'models' => []];
            }

            public function predict(string $csvPath, string $filename): array
            {
                return $this->error ? throw $this->error : ['summary' => [
                    'total_records' => 1,
                    'binary' => ['benign' => 0, 'attack' => 1],
                    'decision_counts' => ['UNCERTAIN_REVIEW' => 0],
                    'category_counts' => ['DDoS' => 1],
                    'most_frequent_attack' => 'DDoS',
                ]];
            }
        };

        return new App(
            new Config('http://unused', $this->dir, [self::ORIGIN]),
            $ml,
            new AnalysisStore($this->dir),
            new CsvValidator(self::features()),
        );
    }

    private function upload(string $content, string $name = 'traffic.csv'): Request
    {
        $path = "{$this->dir}/upload.tmp";
        file_put_contents($path, $content);

        return new Request('POST', '/api/analyze', self::ORIGIN, ['name' => $name, 'tmp_name' => $path, 'error' => UPLOAD_ERR_OK]);
    }

    private function csv(): string
    {
        return implode(',', self::features()) . "\n" . implode(',', array_fill(0, 40, '0')) . "\n";
    }

    /** @return list<string> */
    private static function features(): array
    {
        return json_decode((string) file_get_contents(__DIR__ . '/../config/features.json'), true);
    }
}
