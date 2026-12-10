<?php

declare(strict_types=1);

namespace App\Deprecated\Bus;

use App\Deprecated\Bus\Exceptions\CommandNestingTooDeep;
use Closure;
use Illuminate\Container\Attributes\Scoped;

/**
 * How deep commands dispatched from handlers are nested in this request; eight levels at most.
 *
 * @deprecated
 */
#[Scoped]
final class CommandNesting
{
    private const int LIMIT = 8;

    /**
     * @var list<class-string>
     */
    private array $commands = [];

    /**
     * Runs the command's work one level deeper, and comes back up when it ends, also when it throws.
     *
     * @template TResult
     *
     * @param  class-string  $command
     * @param  Closure(): TResult  $work
     * @return TResult
     *
     * @throws CommandNestingTooDeep when the commands are nested as deep as they may go
     */
    public function within(string $command, Closure $work): mixed
    {
        if ($this->hasReachedDepthLimit()) {
            throw CommandNestingTooDeep::at(count($this->commands) + 1);
        }

        $this->commands[] = $command;

        try {
            return $work();
        } finally {
            array_pop($this->commands);
        }
    }

    /**
     * Whether the command running now was dispatched from another command's handler.
     */
    public function isNested(): bool
    {
        return count($this->commands) > 1;
    }

    /**
     * Whether the command running now was dispatched from the handler of the command named.
     *
     * @param  class-string  $command
     */
    public function isChildOf(string $command): bool
    {
        $count = count($this->commands);

        return $count > 1 && $this->commands[$count - 2] === $command;
    }

    public function runs(string $command): bool
    {
        return end($this->commands) === $command;
    }

    /**
     * Whether no command runs in this request now: the outermost one, if any, has returned.
     */
    public function isEmpty(): bool
    {
        return $this->commands === [];
    }

    private function hasReachedDepthLimit(): bool
    {
        return count($this->commands) >= self::LIMIT;
    }
}
