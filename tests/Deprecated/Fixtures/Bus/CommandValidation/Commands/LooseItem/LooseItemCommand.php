<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\CommandValidation\Commands\LooseItem;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Bus\Exceptions\CommandDispatcherMissing;

/**
 * A command that is neither readonly nor built on the base: it loads, and the registry refuses it as not readonly.
 *
 * @implements Command<mixed>
 */
final class LooseItemCommand implements Command
{
    private ActorReference|null $dispatcher = null;

    public function __construct() {}

    public function actor(): ActorReference
    {
        if ($this->dispatcher === null) {
            throw CommandDispatcherMissing::forCommand(self::class);
        }

        return $this->dispatcher;
    }

    public function withDispatcher(ActorReference $dispatcher): static
    {
        $copy = clone $this;
        $copy->dispatcher = $dispatcher;

        return $copy;
    }
}
