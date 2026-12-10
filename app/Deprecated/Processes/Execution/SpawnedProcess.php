<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Execution;

use App\Deprecated\Processes\Dtos\SegmentEnd;

/**
 * One external segment started with proc_open from an argv array, never a shell string. It hands each piece of its output
 * to a callback as it is read and reports its own end: an exit status, or the signal that killed it.
 *
 * @deprecated
 */
final class SpawnedProcess
{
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

    /** @param array<int, resource> $streams */
    /** @return array<int, resource> */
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
    /** @param resource $stream */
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
