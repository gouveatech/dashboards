<?php

declare(strict_types=1);

require __DIR__ . '/browser-cdp.php';

$root = dirname(__DIR__);
$chrome = getenv('CHROME_BIN') ?: null;
if ($chrome === null || !is_file($chrome)) {
    $candidates = PHP_OS_FAMILY === 'Windows'
        ? ['C:/Program Files/Google/Chrome/Application/chrome.exe', 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe']
        : ['/usr/bin/google-chrome', '/usr/bin/chromium', '/usr/bin/chromium-browser', '/usr/bin/microsoft-edge'];
    foreach ($candidates as $candidate) {
        if (is_file($candidate)) {
            $chrome = $candidate;
            break;
        }
    }
}
if ($chrome === null) {
    fwrite(STDERR, "A supported real browser was not found. Set CHROME_BIN to Chrome or Edge.\n");
    exit(1);
}

$socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
if (!is_resource($socket)) {
    fwrite(STDERR, "Cannot reserve a local browser test port.\n");
    exit(1);
}
$profileRoot = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'gt-dashboard-browser-' . bin2hex(random_bytes(8));
if (!mkdir($profileRoot, 0700) && !is_dir($profileRoot)) {
    fclose($socket);
    fwrite(STDERR, "Cannot create the isolated browser profile directory.\n");
    exit(1);
}
$address = stream_socket_get_name($socket, false);
fclose($socket);
$port = (int) substr((string) strrchr((string) $address, ':'), 1);
$nullDevice = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';
$server = proc_open(
    [PHP_BINARY, '-S', '127.0.0.1:' . $port, 'tests/browser/router.php'],
    [0 => ['pipe', 'r'], 1 => ['file', $nullDevice, 'ab'], 2 => ['file', $nullDevice, 'ab']],
    $serverPipes,
    $root,
    null,
    ['bypass_shell' => true],
);
if (!is_resource($server)) {
    removeTree($profileRoot);
    fwrite(STDERR, "Could not start the isolated browser fixture server.\n");
    exit(1);
}
fclose($serverPipes[0]);

$status = 0;
try {
    $ready = false;
    for ($attempt = 0; $attempt < 100; $attempt++) {
        $connection = @fsockopen('127.0.0.1', $port, $connectError, $connectMessage, 0.1);
        if (is_resource($connection)) {
            fclose($connection);
            $ready = true;
            break;
        }
        usleep(25_000);
    }
    if (!$ready) {
        throw new RuntimeException('The isolated PHP browser server did not become ready.');
    }

    $requestedWidths = getenv('GT_DASHBOARD_BROWSER_WIDTHS');
    $widths = $requestedWidths === false || trim($requestedWidths) === ''
        ? [1920, 1440, 1366, 1280, 1024, 768, 390]
        : array_map('intval', explode(',', $requestedWidths));
    $base = 'http://127.0.0.1:' . $port;
    $browser = CdpBrowser::launch($chrome, $profileRoot);
    try {
        $runs = [];
        foreach ($widths as $width) {
            $runs[] = ['Browser viewport ' . $width . 'px (light)', '/?mode=layout&theme=light', $width, false];
        }
        foreach ([390, 1440] as $width) {
            $runs[] = ['Browser viewport ' . $width . 'px (dark)', '/?mode=layout&theme=dark', $width, false];
        }
        $runs[] = ['Deferred frame, IntersectionObserver, native wheel', '/?mode=lazy&theme=light', 1440, true];
        $runs[] = ['Deferred frame, passive scroll fallback, native wheel', '/?mode=lazy-fallback&theme=light', 1440, true];
        $runs[] = ['Mismatched frame response during automatic load', '/?mode=missing&theme=light', 1440, false];
        $runs[] = ['Widget inside a hidden container', '/?mode=hidden&theme=light', 1440, false];
        foreach ($runs as [$label, $path, $width, $wheel]) {
            $result = $browser->check($base . $path, $width, 900, $wheel);
            if ($result['status'] !== 'pass') {
                throw new RuntimeException($label . ' failed: ' . $result['text']);
            }
            fwrite(STDOUT, $label . ': ' . $result['text'] . "\n");
        }
    } finally {
        $browser->close();
    }

    $noJs = runBrowser($chrome, 'http://127.0.0.1:' . $port . '/?mode=nojs&theme=light', 390, $profileRoot, true);
    foreach (['href="/widgets/orders"', 'Carregar widget', '<details', 'gt-dashboard-orders'] as $required) {
        if (!str_contains($noJs, $required)) {
            throw new RuntimeException('No-JavaScript fallback is missing ' . $required . '.');
        }
    }
    if (str_contains($noJs, 'browser-check.mjs') || str_contains($noJs, 'type="importmap"')) {
        throw new RuntimeException('The no-JavaScript fixture unexpectedly emitted module scripts.');
    }
    fwrite(STDOUT, "JavaScript-disabled HTTP link and native disclosure fallback: passed.\n");
} catch (Throwable $exception) {
    fwrite(STDERR, $exception->getMessage() . "\n");
    $status = 1;
} finally {
    proc_terminate($server);
    proc_close($server);
    removeTree($profileRoot);
}
exit($status);

function runBrowser(string $browser, string $url, int $width, string $profileRoot, bool $noJavaScript = false): string
{
    $arguments = [
        $browser,
        '--headless=new',
        '--no-sandbox',
        '--disable-gpu',
        '--disable-extensions',
        '--disable-crash-reporter',
        '--disable-breakpad',
        '--no-first-run',
        '--no-default-browser-check',
        '--user-data-dir=' . $profileRoot . DIRECTORY_SEPARATOR . 'profile-' . bin2hex(random_bytes(4)),
        '--window-size=' . $width . ',900',
        '--virtual-time-budget=11000',
        '--dump-dom',
    ];
    if ($noJavaScript) {
        $arguments[] = '--disable-javascript';
    }
    $arguments[] = $url;
    $process = proc_open($arguments, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, dirname(__DIR__), null, ['bypass_shell' => true]);
    if (!is_resource($process)) {
        throw new RuntimeException('Could not start the real browser process.');
    }
    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exitCode = proc_close($process);
    if ($exitCode !== 0 || !is_string($stdout) || $stdout === '') {
        throw new RuntimeException('The browser process failed: ' . trim((string) $stderr));
    }

    return $stdout;
}

function extractResult(string $dom): string
{
    if (preg_match('/<output[^>]*id="dashboard-browser-result"[^>]*>(.*?)<\/output>/s', $dom, $match) !== 1) {
        return 'result element unavailable; ' . trim(substr(preg_replace('/\s+/', ' ', strip_tags($dom)) ?? $dom, 0, 500));
    }

    return trim(html_entity_decode(strip_tags($match[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
}

function removeTree(string $path): void
{
    if (!file_exists($path) && !is_link($path)) {
        return;
    }
    if (is_link($path) || !is_dir($path)) {
        unlink($path);
        return;
    }
    $items = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST,
    );
    foreach ($items as $item) {
        if (!$item instanceof SplFileInfo) {
            throw new RuntimeException('The browser profile contains an unexpected directory entry.');
        }
        if ($item->isLink() || !$item->isDir()) {
            unlink($item->getPathname());
        } else {
            rmdir($item->getPathname());
        }
    }
    rmdir($path);
}
