<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\CommandValidation\Commands\BaselessItem;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Bus\Exceptions\CommandDispatcherMissing;

/**
 * A final readonly command that implements the interface itself instead of extending the base command.
 *
 * @implements Command<mixed>
 */
final readonly class BaselessItemCommand implements Command
{
    public function __construct() {}

    public function actor(): ActorReference
    {
        throw CommandDispatcherMissing::forCommand(self::class);
    }

    public function withDispatcher(ActorReference $dispatcher): static
    {
        return $this;
    }
}
