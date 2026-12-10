<?php

declare(strict_types=1);

namespace App\Deprecated\States\Engine\Support\Ticks;

use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\States\Engine\Support\Exceptions\TickCommandLimitExceeded;

/**
 * The commands one tick asks for, in the order they run; a tick asks for a few at most.
 *
 * @deprecated
 */
final readonly class TickCommandList
{
    public const int MAXIMUM = 10;

    /**
     * @param  list<Command<mixed>>  $commands
     */
    private function __construct(private array $commands) {}

    public static function none(): self
    {
        return new self([]);
    }

    /**
     * @param  Command<mixed>  ...$commands
     *
     * @throws TickCommandLimitExceeded
     */
    public static function of(Command ...$commands): self
    {
        if (self::exceedsCommandLimit($commands)) {
            throw TickCommandLimitExceeded::count(count($commands), self::MAXIMUM);
        }

        return new self(array_values($commands));
    }

    /**
     * @return list<Command<mixed>>
     */
    public function all(): array
    {
        return $this->commands;
    }

    public function isEmpty(): bool
    {
        return $this->commands === [];
    }

    /** @param  array<array-key, Command<mixed>>  $commands */
    private static function exceedsCommandLimit(array $commands): bool
    {
        return count($commands) > self::MAXIMUM;
    }
}
