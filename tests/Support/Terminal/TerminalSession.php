<?php

declare(strict_types=1);

namespace Tests\Support\Terminal;

use RuntimeException;

/**
 * A program running in a real terminal of a fixed size, through script, with the test as the user at the keyboard:
 * it presses keys and reads the screen the program draws.
 */
final class TerminalSession
{
    private const array KEYS = [
        'enter' => "\r",
        'escape' => "\e",
        'tab' => "\t",
        'space' => ' ',
        'up' => "\e[A",
        'down' => "\e[B",
        'right' => "\e[C",
        'left' => "\e[D",
        'backspace' => "\x7f",
        'f12' => "\e[24~",
    ];

    private const int WAIT_STEP_MICROSECONDS = 50_000;

    /**
     * @var resource
     */
    private $process;

    /**
     * @var array<int, resource>
     */
    private array $pipes;

    private TerminalEmulator $screen;

    private int|null $exitCode = null;

    private string $transcript = '';

    /**
     * Starts the command in a terminal of the width and height, with the environment.
     *
     * @param  string  $command
     * @param  array<string, string>  $environment
     * @param  int  $width
     * @param  int  $height
     */
    public function __construct(string $command, array $environment, int $width = 80, int $height = 24)
    {
        $this->screen = new TerminalEmulator($width, $height);

        $sized = "stty rows {$height} cols {$width}; exec {$command}";

        $started = proc_open(['script', '-q', '-e', '-c', $sized, '/dev/null'], [
            ['pipe', 'r'],
            ['pipe', 'w'],
            ['pipe', 'w'],
        ], $pipes, null, $environment + ['TERM' => 'xterm-256color']);

        if ($started === false) {
            throw new RuntimeException("The terminal for {$command} did not start.");
        }

        $this->process = $started;
        $this->pipes = $pipes;

        stream_set_blocking($this->pipes[1], false);
        stream_set_blocking($this->pipes[2], false);
    }

    /**
     * Presses a key by its name (enter, escape, tab, up, down, backspace, f12, ctrl+u) or types the text.
     */
    public function press(string $key): void
    {
        $this->send(self::KEYS[$key] ?? self::controlKeyOf($key) ?? $key);
    }

    /**
     * Pastes the text at once, between the marks a terminal puts around a paste.
     */
    public function paste(string $text): void
    {
        $this->send("\e[200~{$text}\e[201~");
    }

    /**
     * Writes the bytes to the terminal at once.
     */
    private function send(string $bytes): void
    {
        fwrite($this->pipes[0], $bytes);

        fflush($this->pipes[0]);
    }

    /**
     * Waits until the screen shows the text, and gives the screen; fails after the seconds with what it shows.
     */
    public function waitFor(string $text, float $seconds = 20.0): TerminalEmulator
    {
        $deadline = microtime(true) + $seconds;

        while (microtime(true) < $deadline) {
            $this->read();

            if (str_contains($this->screen->text(), $text)) {
                return $this->screen;
            }

            if (! $this->isRunning()) {
                break;
            }

            usleep(self::WAIT_STEP_MICROSECONDS);
        }

        throw new RuntimeException("The screen did not show {$text}:\n{$this->screen->text()}");
    }

    /**
     * Waits until the program ends, and gives its exit code.
     */
    public function waitForExit(float $seconds = 20.0): int
    {
        $deadline = microtime(true) + $seconds;

        while ($this->isRunning() && microtime(true) < $deadline) {
            $this->read();

            usleep(self::WAIT_STEP_MICROSECONDS);
        }

        $this->read();

        return $this->exitCode ?? throw new RuntimeException("The program did not end:\n{$this->screen->text()}");
    }

    /**
     * Whether the program has ended, so waitForExit gives its exit code at once.
     */
    public function hasEnded(): bool
    {
        $this->read();

        return ! $this->isRunning();
    }

    /**
     * The command lines of the program and of all it started that still run; none where the system does not list them.
     *
     * @return list<string>
     */
    public function programs(): array
    {
        $parents = self::parentsOfPrograms();
        $found = [proc_get_status($this->process)['pid']];

        for ($index = 0; $index < count($found); $index++) {
            array_push($found, ...array_keys($parents, $found[$index], true));
        }

        $lines = array_map(static fn (int $pid): string => (string) @file_get_contents("/proc/{$pid}/cmdline"), $found);

        return array_values(array_filter($lines));
    }

    /**
     * Every byte the program drew so far, escape codes included.
     */
    public function transcript(): string
    {
        $this->read();

        return $this->transcript;
    }

    /**
     * The screen as it is now.
     */
    public function screen(): TerminalEmulator
    {
        $this->read();

        return $this->screen;
    }

    /**
     * Stops the program when it still runs and closes the terminal.
     */
    public function close(): void
    {
        if ($this->isRunning()) {
            proc_terminate($this->process);
        }

        foreach ($this->pipes as $pipe) {
            fclose($pipe);
        }

        proc_close($this->process);
    }

    /**
     * The id of the program that started each program that runs, by its own id.
     *
     * @return array<int, int>
     */
    private static function parentsOfPrograms(): array
    {
        $parents = [];

        foreach (glob('/proc/[0-9]*/stat') ?: [] as $path) {
            // A program may end between the list and the read. Its name, in brackets, may hold spaces.
            $fields = explode(' ', trim((string) strrchr((string) @file_get_contents($path), ')'), ') '));

            if (isset($fields[1])) {
                $parents[(int) basename(dirname($path))] = (int) $fields[1];
            }
        }

        return $parents;
    }

    /**
     * The bytes of a key pressed with Control, such as ctrl+u; null for any other name.
     */
    private static function controlKeyOf(string $key): string|null
    {
        if (preg_match('/^ctrl\+([a-z])$/', $key, $match) !== 1) {
            return null;
        }

        return chr(ord($match[1]) & 0x1F);
    }

    /**
     * Hands what the program drew since the last read to the screen.
     */
    private function read(): void
    {
        $drawn = stream_get_contents($this->pipes[1]);

        if (is_string($drawn) && $drawn !== '') {
            $this->transcript .= $drawn;

            $this->screen->write($drawn);
        }
    }

    /**
     * Whether the program still runs; keeps its exit code once it ended.
     */
    private function isRunning(): bool
    {
        $status = proc_get_status($this->process);

        if ($status['running']) {
            return true;
        }

        $this->exitCode ??= $status['exitcode'];

        return false;
    }
}
