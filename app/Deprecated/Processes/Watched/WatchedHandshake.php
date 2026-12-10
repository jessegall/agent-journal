<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Watched;

use App\Deprecated\Processes\Exceptions\WatchedStartFailed;
use Closure;

/**
 * Reads the first line a watched command's start prints on its standard output, the id of the process group the
 * command leads, and passes on every byte after it as the command's own output.
 *
 * @deprecated
 */
final class WatchedHandshake
{
    /**
     * The most digits a process id has.
     */
    private const int GROUP_DIGIT_LIMIT = 10;

    private string $line = '';

    private bool $isRead = false;

    /**
     * The command's own output among the bytes; the group's id goes to the closure once, when its line is whole.
     *
     * @param  Closure(int): void  $groupRead
     *
     * @throws WatchedStartFailed
     */
    public function read(string $bytes, Closure $groupRead): string
    {
        if ($this->hasReadHandshake()) {
            return $bytes;
        }

        $this->line .= $bytes;
        $end = strpos($this->line, "\n");

        if ($end === false) {
            $this->assertDigitsSoFar($this->line);

            return '';
        }

        return $this->reportGroup($end, $groupRead);
    }

    /**
     * @throws WatchedStartFailed
     */
    public function assertRead(): void
    {
        if (! $this->hasReadHandshake()) {
            throw WatchedStartFailed::silent();
        }
    }

    /**
     * @throws WatchedStartFailed
     */
    private function assertDigitsSoFar(string $line): void
    {
        if ($this->isGroupNumber($line)) {
            throw WatchedStartFailed::malformed($line);
        }
    }

    /**
     * The group id the line names: a process id above 1, as the first process of the container is never a group.
     *
     * @throws WatchedStartFailed
     */
    private static function groupOf(string $line): int
    {
        if (self::hasInvalidProcessGroup($line)) {
            throw WatchedStartFailed::malformed($line);
        }

        return (int) $line;
    }

    /** @param Closure(int): void $read */
    private function reportGroup(int $end, Closure $read): string
    {
        $groupText = substr($this->line, 0, $end);
        $group = self::groupOf($groupText);
        $this->isRead = true;
        $read($group);

        return substr($this->line, $end + 1);
    }

    private function isGroupNumber(string $line): bool
    {
        return preg_match('/^[0-9]{0,'.self::GROUP_DIGIT_LIMIT.'}$/', $line) !== 1;
    }

    private function hasReadHandshake(): bool
    {
        return (bool) ($this->isRead);
    }

    private static function hasInvalidProcessGroup(string $line): bool
    {
        return preg_match('/^[0-9]{1,'.self::GROUP_DIGIT_LIMIT.'}$/', $line) !== 1 || (int) $line < 2;
    }
}
