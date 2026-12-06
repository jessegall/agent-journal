<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\CommandValidation\Commands\LooseItem;

use App\Actors\ActorReference;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Contracts\Command;
use App\Bus\Exceptions\CommandDispatcherMissing;
use Tests\Fixtures\Bus\Policies\FixturePolicy;

/**
 * A command that is neither readonly nor built on the base: it loads, and the registry refuses it as not readonly.
 *
 * @implements Command<mixed>
 */
#[Authorize(FixturePolicy::class, AccessType::Edit)]
final class LooseItemCommand implements Command
{
    private ActorReference|null $dispatcher = null;

    public function __construct() {}

    public function dispatchedBy(): ActorReference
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
