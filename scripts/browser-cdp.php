<?php

declare(strict_types=1);

/**
 * Minimal Chrome DevTools Protocol client for the browser checks (test tooling, not shipped in the dist).
 * It drives a real headless Chrome in real time: exact viewport metrics and native mouse-wheel input,
 * so deferred widgets are proven with genuine scroll and IntersectionObserver delivery.
 */
final class CdpBrowser
{
    /** @var resource */
    private $process;
    private CdpConnection $page;
    private CdpConnection $browser;

    /** @param resource $process */
    private function __construct($process, CdpConnection $browser, CdpConnection $page)
    {
        $this->process = $process;
        $this->browser = $browser;
        $this->page = $page;
    }

    public static function launch(string $chrome, string $profileRoot): self
    {
        $profile = $profileRoot . DIRECTORY_SEPARATOR . 'profile-cdp-' . bin2hex(random_bytes(4));
        $nullDevice = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';
        $process = proc_open([
            $chrome,
            '--headless=new',
            '--no-sandbox',
            '--disable-gpu',
            '--disable-extensions',
            '--disable-crash-reporter',
            '--disable-breakpad',
            '--no-first-run',
            '--no-default-browser-check',
            '--remote-debugging-port=0',
            '--user-data-dir=' . $profile,
            '--window-size=1920,1080',
            'about:blank',
        ], [0 => ['pipe', 'r'], 1 => ['file', $nullDevice, 'ab'], 2 => ['file', $nullDevice, 'ab']], $pipes, null, null, ['bypass_shell' => true]);
        if (!is_resource($process)) {
            throw new RuntimeException('Could not start the real browser process.');
        }
        fclose($pipes[0]);

        $portFile = $profile . DIRECTORY_SEPARATOR . 'DevToolsActivePort';
        $deadline = microtime(true) + 20;
        $lines = [];
        while (microtime(true) < $deadline) {
            $contents = is_file($portFile) ? (string) file_get_contents($portFile) : '';
            $lines = preg_split('/\R/', trim($contents)) ?: [];
            if (count($lines) >= 2 && ctype_digit($lines[0])) {
                break;
            }
            usleep(50_000);
        }
        if (count($lines) < 2 || !ctype_digit($lines[0])) {
            proc_terminate($process);
            proc_close($process);
            throw new RuntimeException('The browser did not expose its DevTools endpoint.');
        }
        $port = (int) $lines[0];
        $browser = CdpConnection::open($port, $lines[1]);
        $targets = json_decode((string) @file_get_contents('http://127.0.0.1:' . $port . '/json/list'), true);
        $pagePath = null;
        foreach (is_array($targets) ? $targets : [] as $target) {
            if (is_array($target) && ($target['type'] ?? null) === 'page' && is_string($target['webSocketDebuggerUrl'] ?? null)) {
                $pagePath = (string) parse_url($target['webSocketDebuggerUrl'], PHP_URL_PATH);
                break;
            }
        }
        if ($pagePath === null) {
            throw new RuntimeException('The browser did not expose a page target.');
        }
        $page = CdpConnection::open($port, $pagePath);
        $page->call('Page.enable');
        $page->call('Runtime.enable');
        $page->call('Emulation.setFocusEmulationEnabled', ['enabled' => true]);

        return new self($process, $browser, $page);
    }

    /**
     * Load a page at an exact viewport and return the in-page check result.
     *
     * @return array{status: string, text: string}
     */
    public function check(string $url, int $width, int $height, bool $wheel = false): array
    {
        $this->page->call('Emulation.setDeviceMetricsOverride', ['width' => $width, 'height' => $height, 'deviceScaleFactor' => 1, 'mobile' => false]);
        $this->page->clearEvents();
        $this->page->call('Page.navigate', ['url' => $url]);
        $this->page->waitEvent('Page.loadEventFired', 20);

        if ($wheel) {
            if ($this->poll("document.getElementById('dashboard-browser-result')?.dataset.ready ?? ''", 'scroll', 15) !== 'scroll') {
                return $this->result();
            }
            for ($step = 0; $step < 60; $step++) {
                $inView = $this->evaluate("(() => { const f = document.querySelector('[data-gt-frame=\"gt-dashboard-orders\"]'); if (!f) return 'missing'; const r = f.getBoundingClientRect(); return r.top <= innerHeight && r.bottom >= 0 ? 'yes' : 'no'; })()");
                if ($inView !== 'no') {
                    break;
                }
                $this->page->call('Input.dispatchMouseEvent', [
                    'type' => 'mouseWheel', 'x' => intdiv($width, 2), 'y' => intdiv($height, 2), 'deltaX' => 0, 'deltaY' => 240,
                ]);
                usleep(80_000);
            }
        }
        $this->poll("document.getElementById('dashboard-browser-result')?.dataset.browserStatus ?? ''", 'done', 25);

        return $this->result();
    }

    public function close(): void
    {
        try {
            $this->browser->send('Browser.close');
        } catch (Throwable) {
            // The process is terminated below either way.
        }
        $deadline = microtime(true) + 10;
        while (microtime(true) < $deadline) {
            $status = proc_get_status($this->process);
            if (!$status['running']) {
                break;
            }
            usleep(100_000);
        }
        if (proc_get_status($this->process)['running']) {
            proc_terminate($this->process);
        }
        proc_close($this->process);
    }

    /** @return array{status: string, text: string} */
    private function result(): array
    {
        return [
            'status' => $this->evaluate("document.getElementById('dashboard-browser-result')?.dataset.browserStatus ?? 'missing'"),
            'text' => $this->evaluate("document.getElementById('dashboard-browser-result')?.textContent ?? 'result element unavailable'"),
        ];
    }

    /** Poll an expression until it returns $expected ('done' accepts pass or fail) or the timeout expires. */
    private function poll(string $expression, string $expected, float $seconds): string
    {
        $deadline = microtime(true) + $seconds;
        $value = '';
        while (microtime(true) < $deadline) {
            $value = $this->evaluate($expression);
            if ($value === $expected || ($expected === 'done' && in_array($value, ['pass', 'fail'], true))) {
                break;
            }
            usleep(100_000);
        }

        return $value;
    }

    private function evaluate(string $expression): string
    {
        $response = $this->page->call('Runtime.evaluate', ['expression' => 'String(' . $expression . ')', 'returnByValue' => true]);
        $result = $response['result'] ?? null;
        $inner = is_array($result) ? ($result['result'] ?? null) : null;
        $value = is_array($inner) ? ($inner['value'] ?? '') : '';

        return is_string($value) ? $value : '';
    }
}

/** One WebSocket connection to a DevTools target. */
final class CdpConnection
{
    /** @var resource */
    private $socket;
    private int $nextId = 0;
    /** @var list<array<mixed>> */
    private array $events = [];

    /** @param resource $socket */
    private function __construct($socket)
    {
        $this->socket = $socket;
    }

    public static function open(int $port, string $path): self
    {
        $socket = @stream_socket_client('tcp://127.0.0.1:' . $port, $errno, $error, 10);
        if (!is_resource($socket)) {
            throw new RuntimeException('Cannot connect to the browser DevTools endpoint.');
        }
        $key = base64_encode(random_bytes(16));
        fwrite($socket, "GET {$path} HTTP/1.1\r\nHost: 127.0.0.1:{$port}\r\nUpgrade: websocket\r\nConnection: Upgrade\r\n"
            . "Sec-WebSocket-Key: {$key}\r\nSec-WebSocket-Version: 13\r\n\r\n");
        $headers = '';
        $deadline = microtime(true) + 10;
        while (!str_contains($headers, "\r\n\r\n") && microtime(true) < $deadline) {
            $chunk = fgets($socket);
            if ($chunk === false) {
                break;
            }
            $headers .= $chunk;
        }
        if (!str_starts_with($headers, 'HTTP/1.1 101')) {
            throw new RuntimeException('The browser refused the DevTools WebSocket upgrade.');
        }

        return new self($socket);
    }

    /**
     * @param array<string, mixed> $params
     * @return array<mixed>
     */
    public function call(string $method, array $params = [], float $timeout = 20): array
    {
        $id = $this->send($method, $params);
        $deadline = microtime(true) + $timeout;
        while (microtime(true) < $deadline) {
            $message = $this->read($deadline);
            if ($message === null) {
                break;
            }
            if (($message['id'] ?? null) === $id) {
                if (isset($message['error'])) {
                    throw new RuntimeException('DevTools ' . $method . ' failed: ' . json_encode($message['error']));
                }

                return $message;
            }
            if (isset($message['method'])) {
                $this->events[] = $message;
            }
        }
        throw new RuntimeException('DevTools ' . $method . ' timed out.');
    }

    /** @param array<string, mixed> $params */
    public function send(string $method, array $params = []): int
    {
        $id = ++$this->nextId;
        $payload = (string) json_encode(['id' => $id, 'method' => $method, 'params' => (object) $params], JSON_THROW_ON_ERROR);
        $length = strlen($payload);
        $header = chr(0x81);
        if ($length < 126) {
            $header .= chr(0x80 | $length);
        } elseif ($length < 65536) {
            $header .= chr(0x80 | 126) . pack('n', $length);
        } else {
            $header .= chr(0x80 | 127) . pack('J', $length);
        }
        $mask = random_bytes(4);
        $masked = '';
        for ($i = 0; $i < $length; $i++) {
            $masked .= $payload[$i] ^ $mask[$i % 4];
        }
        fwrite($this->socket, $header . $mask . $masked);

        return $id;
    }

    public function clearEvents(): void
    {
        $this->events = [];
    }

    public function waitEvent(string $method, float $seconds): void
    {
        $deadline = microtime(true) + $seconds;
        while (true) {
            foreach ($this->events as $index => $event) {
                if (($event['method'] ?? null) === $method) {
                    array_splice($this->events, $index, 1);

                    return;
                }
            }
            $message = microtime(true) < $deadline ? $this->read($deadline) : null;
            if ($message === null) {
                throw new RuntimeException('The browser did not report ' . $method . '.');
            }
            if (isset($message['method'])) {
                $this->events[] = $message;
            }
        }
    }

    /** @return array<mixed>|null */
    private function read(float $deadline): ?array
    {
        $payload = '';
        while (true) {
            $head = $this->readExact(2, $deadline);
            if ($head === null) {
                return null;
            }
            $opcode = ord($head[0]) & 0x0f;
            $final = (ord($head[0]) & 0x80) !== 0;
            $length = ord($head[1]) & 0x7f;
            if ($length === 126) {
                $extended = $this->readExact(2, $deadline);
                $length = $extended === null ? 0 : self::unsigned('n', $extended);
            } elseif ($length === 127) {
                $extended = $this->readExact(8, $deadline);
                $length = $extended === null ? 0 : self::unsigned('J', $extended);
            }
            $data = $length > 0 ? $this->readExact($length, $deadline) : '';
            if ($data === null) {
                return null;
            }
            if ($opcode === 0x8) {
                return null;
            }
            if ($opcode === 0x9 || $opcode === 0xA) {
                continue;
            }
            $payload .= $data;
            if ($final) {
                break;
            }
        }
        $decoded = json_decode($payload, true);

        return is_array($decoded) ? $decoded : [];
    }

    private static function unsigned(string $format, string $bytes): int
    {
        $values = unpack($format, $bytes);
        $value = is_array($values) ? ($values[1] ?? null) : null;

        return is_int($value) ? $value : 0;
    }

    private function readExact(int $length, float $deadline): ?string
    {
        $buffer = '';
        while (strlen($buffer) < $length) {
            $remaining = $deadline - microtime(true);
            if ($remaining <= 0) {
                return null;
            }
            if (stream_get_meta_data($this->socket)['unread_bytes'] === 0) {
                $read = [$this->socket];
                $write = null;
                $except = null;
                $ready = stream_select($read, $write, $except, (int) $remaining, (int) (fmod($remaining, 1) * 1_000_000));
                if ($ready === false || $ready === 0) {
                    return null;
                }
            }
            $chunk = fread($this->socket, max(1, $length - strlen($buffer)));
            if ($chunk === false || ($chunk === '' && feof($this->socket))) {
                return null;
            }
            $buffer .= $chunk;
        }

        return $buffer;
    }
}
