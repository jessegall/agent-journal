<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\RefusableCommandSource;
use Domain\Core\Agents\Contracts\StartsOutsideDispatch;
use Illuminate\Container\Attributes\Singleton;
use Override;

/**
 * Lets the state of an agent refuse a command that starts outside dispatch.
 */
#[Singleton]
final readonly class CommandsOutsideDispatch implements RefusableCommandSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isRefusable(Command $command): bool
    {
        return $command instanceof StartsOutsideDispatch && $command->startsOutsideDispatch();
    }
}
