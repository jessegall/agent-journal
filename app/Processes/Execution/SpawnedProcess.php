<?php

declare(strict_types=1);

namespace App\Processes\Execution;

use App\Processes\Contracts\StopSignal as StopSignalContract;
use App\Processes\Dtos\SegmentEnd;
use App\Processes\Enums\OutputStream;

/**
 * One external segment started with proc_open from an argv array, never a shell string. It hands each piece of its output
 * to a callback as it is read and reports its own end: an exit status, or the signal that killed it.
 */
final class SpawnedProcess
{
    /**
     * How long the streams may stay open after the process ended, for descendants that still hold them.
     */
    public const int DRAIN_SECONDS = 10;

    /**
     * The most bytes of one stream gathered before they are handed on as one piece.
     */
    private const int EXCERPT_BYTE_LIMIT = 1_048_576;

    /**
     * @var array{running: bool, signaled: bool, termsig: int, exitcode: int}|null
     */
    private array|null $endStatus = null;

    /**
     * @param  resource  $process
     * @param  array<int, resource>  $pipes
     */
    private function __construct(private $process, private array $pipes, public readonly int $pid) {}

    /**
     * @param  list<string>  $argv
     * @param  array<int, array<int, string|int>>  $descriptors
     * @param  array<string, string>  $environment
     */
    public static function start(array $argv, array $descriptors, string $folder, array $environment): self|string
    {
        $command = [
            'setsid',
            ...$argv,
        ];

        return self::startCommand($command, $descriptors, $folder, $environment);
    }

    /**
     * Reads both output streams until they close, handing each piece to the callback. It reports false when the streams
     * were still open at the drain deadline after the process ended, so the capture is incomplete.
     *
     * @param  callable(OutputStream, string): void  $onOutput
     */
    public function drain(
        callable $onOutput,
        float $seconds = self::DRAIN_SECONDS,
        StopSignalContract $stop = new StopSignal(),
    ): bool {
        $streams = $this->nonblockingStreams();

        return $this->drainStreams($streams, $onOutput, $seconds, $stop);
    }

    /**
     * Waits for the process to end and reports how: its exit status, or the signal that killed it, never a made-up
     * status.
     */
    public function wait(): SegmentEnd
    {
        while (! $this->hasEnded()) {
            usleep(10_000);
        }

        $status = $this->endStatus;
        proc_close($this->process);

        if ($status === null) {
            return SegmentEnd::unavailable('The process status could not be read.');
        }

        return match (true) {
            $status['signaled'] => SegmentEnd::signalled($status['termsig']),
            $status['exitcode'] >= 0 => SegmentEnd::exited($status['exitcode']),
            default => SegmentEnd::unavailable('The process status was already collected elsewhere.'),
        };
    }

    /**
     * The supervisor's ends of the child's pipes that are still open, by descriptor.
     *
     * @return array<int, resource>
     */
    public function openPipes(): array
    {
        return array_filter($this->pipes, is_resource(...));
    }

    /**
     * Stops the process and every descendant in its group: a polite signal, then after the grace period a forced one.
     * It reports true only once the whole group is gone, not just its first process, so a stop is never claimed while
     * a descendant still runs.
     */
    public function stopGroup(float $graceSeconds): bool
    {
        posix_kill(-$this->pid, SIGTERM);
        $deadline = microtime(true) + $graceSeconds;

        $this->waitForGroupExit($deadline);

        posix_kill(-$this->pid, SIGKILL);
        $deadline = microtime(true) + 1;

        $this->waitForGroupExit($deadline);

        return $this->isGroupGone();
    }

    /**
     * Whether the process ended and no other process of its group still lives: a signal of zero reaches none, or
     * every one it reaches is a zombie that has ended and only waits to be reaped.
     */
    public function isGroupGone(): bool
    {
        if (! $this->hasEnded()) {
            return false;
        }

        if (! $this->hasLiveProcessGroup()) {
            return true;
        }

        foreach (self::processStates() as [$group, $state]) {
            if ($this->isLiveGroupMember($group, $state)) {
                return false;
            }
        }

        return true;
    }

    /**
     * The process group and the one-letter state of every process, read from the process table as ps would show it:
     * /proc on Linux, which a slim image ships without ps, and ps elsewhere.
     *
     * @return list<array{int, string}>
     */
    private static function processStates(): array
    {
        $states = [];

        if (PHP_OS_FAMILY === 'Linux') {
            // Each stat line is: pid (name) state ppid pgrp ...; the name may hold spaces, so it is read after its ')'.
            foreach (explode("\n", (string) shell_exec('cat /proc/[0-9]*/stat 2>/dev/null')) as $line) {
                $fields = explode(' ', trim(substr($line, (int) strrpos($line, ')') + 1)));

                if (self::hasProcessFields($fields)) {
                    $states[] = [
                        (int) $fields[2],
                        $fields[0],
                    ];
                }
            }

            return $states;
        }

        foreach (explode("\n", trim((string) shell_exec('ps -A -o pgid= -o stat='))) as $line) {
            [$group, $state] = array_pad(preg_split('/\s+/', trim($line)) ?: [], 2, '');

            $states[] = [
                (int) $group,
                substr($state, 0, 1),
            ];
        }

        return $states;
    }

    /**
     * Whether the process ended; its end status is kept, since the system reports it only once.
     */
    public function hasEnded(): bool
    {
        if ($this->endStatus === null) {
            $status = proc_get_status($this->process);
            $this->endStatus = $status['running'] ? null : $status;
        }

        return $this->endStatus !== null;
    }

    public function kill(int $signal): void
    {
        proc_terminate($this->process, $signal);
    }

    private function endedDeadline(float $seconds): float|null
    {
        if (! $this->hasEnded()) {
            return null;
        }

        return microtime(true) + $seconds;
    }

    /**
     * Hands the gathered output of the stream on once it reaches the size, and gives back what is still gathered.
     *
     * @param  array<int, string>  $gathered
     * @param  callable(OutputStream, string): void  $onOutput
     * @return array<int, string>
     */
    private static function emitted(array $gathered, int $descriptor, int $atLeast, callable $onOutput): array
    {
        if (self::needsMoreOutput($gathered, $descriptor, $atLeast)) {
            return $gathered;
        }

        $stream = $descriptor === 1 ? OutputStream::Stdout : OutputStream::Stderr;
        $onOutput($stream, $gathered[$descriptor]);
        $gathered[$descriptor] = '';

        return $gathered;
    }

    /**
     * The warning PHP gave for the start that failed, or nothing when it gave none.
     */
    private static function lastWarning(): string
    {
        $last = error_get_last();

        if ($last === null) {
            return '';
        }

        return $last['message'];
    }

    /**
     * @param  array<int, resource>  $streams
     * @param  callable(OutputStream, string): void  $onOutput
     */
    private function drainStreams(array $streams, callable $onOutput, float $seconds, StopSignalContract $stop): bool
    {
        $deadline = null;

        /**
         * @var array<int, string> $gathered
         */
        $gathered = [
            1 => '',
            2 => '',
        ];

        while ($streams !== [] && ! $stop->isRequested()) {
            $ready = self::waitForOutput($streams);

            if ($ready === false) {
                break;
            }

            foreach ($streams as $descriptor => $stream) {
                $gathered = self::readOutput($stream, $descriptor, $gathered, $ready, $onOutput);

                if ($this->isAtEndOfStream($stream)) {
                    fclose($stream);
                    unset($streams[$descriptor]);
                }
            }

            $deadline ??= $this->endedDeadline($seconds);

            if ($this->hasTimedOutWithOpenStreams($deadline, $streams)) {
                array_map(fclose(...), $streams);
                break;
            }
        }

        self::flushOutput($gathered, $onOutput);

        return $streams === [];
    }

    /** @param array<int, resource> $streams */
    private static function waitForOutput(array $streams): int|false
    {
        $read = array_values($streams);
        $write = null;
        $except = null;

        return stream_select($read, $write, $except, 1);
    }

    /**
     * @param  resource  $stream
     * @param  array<int, string>  $gathered
     * @param  callable(OutputStream, string): void  $onOutput
     * @return array<int, string>
     */
    private static function readOutput(
        mixed $stream,
        int $descriptor,
        array $gathered,
        int $ready,
        callable $onOutput,
    ): array {
        $bytes = fread($stream, 1_048_576);
        $gathered[$descriptor] .= $bytes === false ? '' : $bytes;
        $atLeast = $ready === 0 || feof($stream) ? 1 : self::EXCERPT_BYTE_LIMIT;

        return self::emitted($gathered, $descriptor, $atLeast, $onOutput);
    }

    /**
     * @param  array<int, string>  $gathered
     * @param  callable(OutputStream, string): void  $onOutput
     */
    private static function flushOutput(array $gathered, callable $onOutput): void
    {
        self::emitted($gathered, 1, 1, $onOutput);
        self::emitted($gathered, 2, 1, $onOutput);
    }

    /** @return array<int, resource> */
    private function nonblockingStreams(): array
    {
        $streams = array_filter([1 => $this->pipes[1] ?? null, 2 => $this->pipes[2] ?? null], is_resource(...));

        foreach ($streams as $stream) {
            stream_set_blocking($stream, false);
        }

        return $streams;
    }

    /**
     * @param  list<string>  $command
     * @param  array<int, array<int, string|int>>  $descriptors
     * @param  array<string, string>  $environment
     */
    private static function startCommand(array $command, array $descriptors, string $folder, array $environment): self|string
    {
        error_clear_last();
        pcntl_signal(SIGPIPE, SIG_DFL);

        try {
            // @phpstan-ignore argument.type (proc_open takes ['redirect', <descriptor>]; its stub does not say so)
            $process = @proc_open($command, $descriptors, $pipes, $folder, $environment);
        } finally {
            pcntl_signal(SIGPIPE, SIG_IGN);
        }

        if (! self::hasProcessResource($process)) {
            $error = self::lastWarning();

            if (self::hasNoStartError($error)) {
                return "{$command[0]} could not be started";
            }

            return $error;
        }

        $status = proc_get_status($process);

        return new self($process, $pipes, (int) $status['pid']);
    }

    private function waitForGroupExit(float $deadline): void
    {
        while (! $this->isGroupGone() && microtime(true) < $deadline) {
            usleep(20_000);
        }
    }

    private function hasLiveProcessGroup(): bool
    {
        return (bool) (posix_kill(-$this->pid, 0));
    }

    private function isLiveGroupMember(int $group, string $state): bool
    {
        return $group === $this->pid && $state !== 'Z';
    }

    /** @param  array<array-key, mixed>  $fields */
    private static function hasProcessFields(array $fields): bool
    {
        return count($fields) >= 3;
    }

    /** @param  array<array-key, mixed>  $gathered */
    private static function needsMoreOutput(array $gathered, int $descriptor, int $atLeast): bool
    {
        return $gathered[$descriptor] === '' || strlen($gathered[$descriptor]) < $atLeast;
    }

    /** @param resource $stream */
    private function isAtEndOfStream(mixed $stream): bool
    {
        return (bool) (feof($stream));
    }

    /**
     * @param  array<array-key, mixed>  $streams
     *
     * @phpstan-assert-if-true !=null $deadline
     * @phpstan-assert-if-true !=array{} $streams
     */
    private function hasTimedOutWithOpenStreams(float|null $deadline, array $streams): bool
    {
        return $deadline !== null && $streams !== [] && microtime(true) > $deadline;
    }

    /**
     * @param  resource|false  $process
     *
     * @phpstan-assert-if-true resource $process
     */
    private static function hasProcessResource(mixed $process): bool
    {
        return is_resource($process);
    }

    /** @phpstan-assert-if-true '' $error */
    private static function hasNoStartError(string $error): bool
    {
        return $error === '';
    }
}
