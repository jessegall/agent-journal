<?php

declare(strict_types=1);

/**
 * What went wrong on one page.
 */
final class Report
{
    private const int LINES_LIMIT = 10;

    private const int CHARACTERS_LIMIT = 200;

    public int $status = 0;

    public bool $isLoading = false;

    public bool $isCut = false;

    public bool $isElementMissing = false;

    public bool $isRefused = false;

    public bool $isTooLarge = false;

    /**
     * @var list<string>
     */
    public array $failures = [];

    /**
     * @var list<string>
     */
    public array $console = [];

    /**
     * @var list<string>
     */
    public array $unloaded = [];

    public function says(string $line): void
    {
        $this->console = self::with($this->console, $line);
    }

    /**
     * Notes a file that did not load, without the query of its address, which may hold a key.
     */
    public function misses(string $address): void
    {
        $this->unloaded = self::with($this->unloaded, (string) strtok($address, '?#'));
    }

    /**
     * @param  list<string>  $lines
     * @param  string  $line
     * @return list<string>
     */
    private static function with(array $lines, string $line): array
    {
        $line = substr($line, 0, self::CHARACTERS_LIMIT);

        if (count($lines) >= self::LINES_LIMIT || in_array($line, $lines, true)) {
            return $lines;
        }

        return [...$lines, $line];
    }
}

/**
 * A headless Chromium on a pipe, spoken to with the DevTools protocol.
 */
final class Browser
{
    private const int CALL_SECONDS = 10;

    private const int SETTLE_MILLISECONDS = 300;

    /**
     * Where a page written in the call is read from: an address of no machine, as a page of a file could show other
     * files of the container.
     */
    public const string WRITTEN_PAGE = 'https://page.invalid/';

    private int $last = 0;

    private string $document;

    /**
     * The messages that arrived whole and are not read yet.
     *
     * @var list<string>
     */
    private array $arrived = [];

    /**
     * The pieces of the message that is still arriving.
     *
     * @var list<string>
     */
    private array $pieces = [];

    /**
     * @var list<array<string, mixed>>
     */
    private array $events = [];

    /**
     * @param  resource  $process
     * @param  resource  $input
     * @param  resource  $output
     */
    private function __construct(private $process, private $input, private $output) {}

    public static function open(string $program, int $gatePort = 0): self
    {
        $arguments = [
            $program,
            '--headless',
            // The container is the sandbox: it has no network, no rights and a read-only disk.
            '--no-sandbox',
            '--disable-gpu',
            '--disable-dev-shm-usage',
            '--hide-scrollbars',
            '--remote-debugging-pipe',
            '--user-data-dir=/tmp/profile',
        ];

        if ($gatePort > 0) {
            // Everything goes through the gate, loopback too, and nothing around it.
            $arguments[] = "--proxy-server=http://127.0.0.1:{$gatePort}";
            $arguments[] = '--proxy-bypass-list=<-loopback>';
            $arguments[] = '--force-webrtc-ip-handling-policy=disable_non_proxied_udp';
        }

        $arguments[] = 'about:blank';

        $silent = ['file', '/dev/null', 'w'];
        $process = proc_open($arguments, [1 => $silent, 2 => $silent, 3 => ['pipe', 'r'], 4 => ['pipe', 'w']], $pipes);

        if ($process === false) {
            throw new RuntimeException('The browser did not start.');
        }

        stream_set_blocking($pipes[4], false);

        return new self($process, $pipes[3], $pipes[4]);
    }

    public function close(): void
    {
        proc_terminate($this->process, 9);
    }

    /**
     * The PNG of the page at the address, as the shot asks for it.
     *
     * @param  string  $address
     * @param  array<string, mixed>  $shot
     * @param  array<string, mixed>  $job
     * @param  Report  $report
     */
    public function pictureOf(string $address, array $shot, array $job, Report $report): string
    {
        if ($shot['width'] > $job['sideLimit']) {
            $report->isTooLarge = true;

            throw new RuntimeException('Too wide.');
        }

        $target = $this->call('Target.createTarget', ['url' => 'about:blank'])['targetId'];
        $attached = ['targetId' => $target, 'flatten' => true];
        $session = $this->call('Target.attachToTarget', $attached)['sessionId'];

        try {
            $this->prepare($session, $shot);

            if ($address === self::WRITTEN_PAGE) {
                $this->callPage($session, 'Fetch.enable', ['patterns' => [['urlPattern' => self::WRITTEN_PAGE]]]);
            }
            $this->visit($session, $address, $job['loadSeconds'], $report);

            $this->note($report);

            if ($report->isRefused) {
                throw new RuntimeException('Refused.');
            }

            return $this->capture($session, $shot, $job['heightLimit'], $report);
        } finally {
            $this->note($report);
            $this->call('Target.closeTarget', ['targetId' => $target]);
            $this->events = [];
        }
    }

    /**
     * Keeps the page written in the call, which answers the request for it.
     */
    public function hold(string $document): void
    {
        $this->document = $document;
    }

    /**
     * @param  string  $session
     * @param  array<string, mixed>  $shot
     */
    private function prepare(string $session, array $shot): void
    {
        foreach (['Page', 'Runtime', 'Network', 'Log'] as $part) {
            $this->callPage($session, "{$part}.enable");
        }

        $this->callPage($session, 'Emulation.setDeviceMetricsOverride', [
            'width' => $shot['width'],
            'height' => $shot['height'],
            'deviceScaleFactor' => 1,
            // Not as a phone, so a page without a viewport line wraps too and is not zoomed out.
            'mobile' => false,
        ]);

        $scheme = ['name' => 'prefers-color-scheme', 'value' => $shot['isDark'] ? 'dark' : 'light'];

        $this->callPage($session, 'Emulation.setEmulatedMedia', ['features' => [$scheme]]);
    }

    private function visit(string $session, string $address, int $seconds, Report $report): void
    {
        $navigated = $this->callPage($session, 'Page.navigate', ['url' => $address]);

        if (isset($navigated['errorText'])) {
            $report->isRefused = true;

            throw new RuntimeException($navigated['errorText']);
        }

        $deadline = microtime(true) + $seconds;

        while (! $this->saw('Page.loadEventFired')) {
            if (! $this->read($deadline)) {
                $report->isLoading = true;
                // A script that never ends is ended, so the page as it is can be pictured.
                $this->callPage($session, 'Runtime.terminateExecution');
                $this->callPage($session, 'Page.stopLoading');

                return;
            }
        }

        $settled = microtime(true) + self::SETTLE_MILLISECONDS / 1000;

        while ($this->read($settled)) {
            // What the page does right after it loaded still counts.
        }
    }

    /**
     * @param  string  $session
     * @param  array<string, mixed>  $shot
     * @param  int  $heightLimit
     * @param  Report  $report
     */
    private function capture(string $session, array $shot, int $heightLimit, Report $report): string
    {
        $size = $this->callPage($session, 'Page.getLayoutMetrics')['cssContentSize'];
        $clip = ['x' => 0, 'y' => 0, 'width' => $shot['width'], 'height' => max($shot['height'], ceil($size['height']))];

        if ($shot['element'] !== null) {
            $clip = $this->boxOf($session, $shot['element']) ?? $clip;
            $report->isElementMissing = ! isset($clip['isElement']);

            unset($clip['isElement']);
        }

        $report->isCut = $clip['height'] > $heightLimit;
        $clip['height'] = min($clip['height'], $heightLimit);
        $clip['width'] = min($clip['width'], 2 * $shot['width']);
        $clip['scale'] = 1;

        $picture = $this->callPage($session, 'Page.captureScreenshot', [
            'format' => 'png',
            'clip' => $clip,
            'captureBeyondViewport' => true,
        ]);

        return (string) base64_decode($picture['data'], true);
    }

    /**
     * Where the first element the selector names stands on the page.
     *
     * @param  string  $session
     * @param  string  $selector
     * @return array<string, mixed>|null
     */
    private function boxOf(string $session, string $selector): array|null
    {
        $named = json_encode($selector, JSON_THROW_ON_ERROR);
        $script = "(() => { const found = document.querySelector({$named}); if (!found) return null;"
            .' const box = found.getBoundingClientRect(); if (!box.width || !box.height) return null;'
            .' return {x: box.x + scrollX, y: box.y + scrollY, width: box.width, height: box.height,'
            .' isElement: true}; })()';

        $answer = $this->callPage($session, 'Runtime.evaluate', ['expression' => $script, 'returnByValue' => true]);

        return $answer['result']['value'] ?? null;
    }

    private function note(Report $report): void
    {
        $addresses = [];

        foreach ($this->events as $event) {
            $values = $event['params'];

            match ($event['method']) {
                'Network.requestWillBeSent' => $addresses[$values['requestId']] = $values['request']['url'],
                'Network.loadingFailed' => isset($addresses[$values['requestId']])
                    ? $report->misses($addresses[$values['requestId']])
                    : null,
                'Network.responseReceived' => $this->noteResponse($values, $report),
                'Runtime.exceptionThrown' => $report->says(
                    $values['exceptionDetails']['exception']['description'] ?? $values['exceptionDetails']['text'],
                ),
                'Runtime.consoleAPICalled' => $values['type'] === 'error' ? $report->says(implode(' ', array_map(
                    static fn (array $given): string => (string) json_encode($given['value'] ?? $given['type']),
                    $values['args'],
                ))) : null,
                default => null,
            };
        }
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  Report  $report
     */
    private function noteResponse(array $values, Report $report): void
    {
        $status = (int) $values['response']['status'];

        if ($values['type'] === 'Document') {
            $report->status = $status;
            $headers = array_change_key_case($values['response']['headers']);
            $report->isRefused = isset($headers['x-screenshot-refused']);
        } elseif ($status >= 400) {
            $report->misses($values['response']['url']);
        }
    }

    private function saw(string $method): bool
    {
        return in_array($method, array_column($this->events, 'method'), true);
    }

    /**
     * Sends the call and waits for its answer, keeping the events that come first.
     *
     * @param  string  $method
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function call(string $method, array $values = []): array
    {
        return $this->send(['method' => $method, 'params' => (object) $values]);
    }

    /**
     * The call to one page.
     *
     * @param  string  $session
     * @param  string  $method
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function callPage(string $session, string $method, array $values = []): array
    {
        return $this->send(['method' => $method, 'params' => (object) $values, 'sessionId' => $session]);
    }

    /**
     * @param  array<string, mixed>  $message
     * @return array<string, mixed>
     */
    private function send(array $message): array
    {
        $id = $this->post($message);

        $deadline = microtime(true) + self::CALL_SECONDS;

        while (($answer = $this->read($deadline, $id)) !== false) {
            if (is_array($answer)) {
                return $answer;
            }
        }

        throw new RuntimeException("The browser did not answer {$message['method']}.");
    }

    /**
     * Reads the next message before the deadline: false when none came, the answer when it is the awaited one, else true.
     *
     * @param  float  $deadline
     * @param  int  $awaited
     * @return array<string, mixed>|bool
     */
    private function read(float $deadline, int $awaited = 0): array|bool
    {
        while ($this->arrived === []) {
            $left = (int) (($deadline - microtime(true)) * 1_000_000);
            $ready = [$this->output];
            $none = null;

            if ($left <= 0 || ! stream_select($ready, $none, $none, intdiv($left, 1_000_000), $left % 1_000_000)) {
                return false;
            }

            $read = (string) fread($this->output, 1_048_576);

            if (! $read && feof($this->output)) {
                throw new RuntimeException('The browser stopped.');
            }

            $this->take($read);
        }

        $message = json_decode((string) array_shift($this->arrived), true, flags: JSON_THROW_ON_ERROR);

        if (isset($message['method'])) {
            $this->events[] = $message;

            if ($message['method'] === 'Fetch.requestPaused') {
                $this->post(['method' => 'Fetch.fulfillRequest', 'sessionId' => $message['sessionId'], 'params' => [
                    'requestId' => $message['params']['requestId'],
                    'responseCode' => 200,
                    'responseHeaders' => [['name' => 'Content-Type', 'value' => 'text/html; charset=utf-8']],
                    'body' => base64_encode($this->document),
                ]]);
            }

            // A question of the page stops it until it is answered, whenever it comes.
            if ($message['method'] === 'Page.javascriptDialogOpening') {
                $this->post(['method' => 'Page.handleJavaScriptDialog', 'params' => ['accept' => false]]
                    + ['sessionId' => $message['sessionId']]);
            }

            return true;
        }

        if (($message['id'] ?? 0) !== $awaited) {
            return true;
        }

        if (isset($message['error'])) {
            throw new RuntimeException($message['error']['message']);
        }

        return $message['result'];
    }

    /**
     * Sends the call without waiting for its answer, and gives its number.
     *
     * @param  array<string, mixed>  $message
     */
    private function post(array $message): int
    {
        $message['id'] = ++$this->last;

        $bytes = json_encode($message, JSON_THROW_ON_ERROR)."\0";

        // A pipe may take a large message in pieces.
        while (strlen($bytes) > 0) {
            $written = fwrite($this->input, $bytes);

            if (! $written) {
                throw new RuntimeException('The browser stopped.');
            }

            $bytes = substr($bytes, $written);
        }

        return $message['id'];
    }

    /**
     * Splits what was read into whole messages, each ended by a zero byte.
     */
    private function take(string $read): void
    {
        $parts = explode("\0", $read);
        $this->pieces[] = array_shift($parts);

        foreach ($parts as $part) {
            $this->arrived[] = implode($this->pieces);
            $this->pieces = [$part];
        }
    }
}
