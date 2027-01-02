<?php

declare(strict_types=1);

namespace KaririCode\Sse\Tests\Integration;

use KaririCode\Sse\Core\Emitter\SseEmitter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The emitter without a stream of its own, under a real web server: the headers,
 * the output buffers, each event on the wire at once, and a client that leaves.
 */
#[CoversClass(SseEmitter::class)]
final class SapiOutputTest extends TestCase
{
    private const string SCRIPT = __DIR__ . '/../Support/sapi-stream.php';

    private string $signals = '';

    /** @var resource */
    private mixed $server;

    private string $address = '';

    protected function setUp(): void
    {
        $this->signals = sys_get_temp_dir() . '/sse-' . bin2hex(random_bytes(6));
        self::assertTrue(mkdir($this->signals));
        // Port 0: the server takes a free port and names it in its first lines. It
        // compresses the output for a client that takes gzip, as a php.ini can ask.
        $server = proc_open([PHP_BINARY, '-d', 'zlib.output_compression=1', '-S', '127.0.0.1:0', self::SCRIPT], [['null'], ['null'], ['pipe', 'w']], $pipes, null, ['SSE_SIGNALS' => $this->signals] + getenv());
        self::assertIsResource($server);
        $this->server = $server;

        while (($line = fgets($pipes[2])) !== false) {
            if (preg_match('~Development Server \(http://([^)]+)\) started~', $line, $match) === 1) {
                $this->address = $match[1];

                break;
            }
        }

        self::assertNotSame('', $this->address, 'the server started');
    }

    protected function tearDown(): void
    {
        proc_terminate($this->server);
        proc_close($this->server);
        array_map(unlink(...), glob($this->signals . '/*') ?: []);
        rmdir($this->signals);
    }

    #[Test]
    public function theClientGetsTheHeadersAndEachEventAtOnce(): void
    {
        $client = $this->request('/events');
        $first = $this->readUntil($client, "data: first\n\n");

        self::assertStringEndsWith("retry: 500\n\ndata: first\n\n", $first, 'the request is still running, so the event did not wait in a buffer');

        touch($this->signals . '/first-was-read');
        $rest = (string) stream_get_contents($client);
        fclose($client);
        [$head] = explode("\r\n\r\n", $first, 2);
        $head = strtolower($head);

        self::assertSame("data: second\n\n", $rest);
        self::assertStringStartsWith('http/1.', $head);
        self::assertStringContainsString(' 200 ok', $head);
        self::assertStringContainsString("\r\ncontent-type: text/event-stream", $head);
        self::assertStringContainsString("\r\ncache-control: no-cache", $head);
        self::assertStringContainsString("\r\nx-accel-buffering: no", $head);
        self::assertStringNotContainsString('keep-alive', $head, 'the web server alone decides the Connection field');
    }

    #[Test]
    public function aBufferThatCompressesDoesNotChangeTheStream(): void
    {
        $client = $this->request('/events', "Accept-Encoding: gzip\r\n");
        [$head, $body] = explode("\r\n\r\n", $this->readUntil($client, "data: first\n\n"), 2);
        fclose($client);

        self::assertStringNotContainsStringIgnoringCase('content-encoding', $head);
        self::assertSame("retry: 500\n\ndata: first\n\n", $body);
    }

    #[Test]
    public function theEmitterSeesThatTheClientLeft(): void
    {
        $client = $this->request('/until-the-client-leaves');
        $this->readUntil($client, ": ping\n\n");
        fclose($client);

        for ($end = microtime(true) + 10; !is_file($this->signals . '/seen') && microtime(true) < $end; usleep(5_000)) {
            clearstatcache();
        }

        self::assertSame('the client left', (string) file_get_contents($this->signals . '/seen'));
    }

    /** @return resource */
    private function request(string $path, string $header = ''): mixed
    {
        $client = stream_socket_client('tcp://' . $this->address, timeout: 5);
        self::assertIsResource($client);
        stream_set_timeout($client, 5);
        fwrite($client, "GET {$path} HTTP/1.1\r\nHost: {$this->address}\r\nAccept: text/event-stream\r\n{$header}\r\n");

        return $client;
    }

    /** @param resource $client */
    private function readUntil(mixed $client, string $end): string
    {
        for ($read = ''; !str_ends_with($read, $end); $read .= $byte) {
            $byte = fgetc($client);

            if ($byte === false) {
                self::fail('the stream ended or stalled after: ' . $read);
            }
        }

        return $read;
    }
}
