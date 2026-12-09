<?php

declare(strict_types=1);

namespace Tests\Fixtures\YieldedCommandOverlap;

use App\Actors\ActorReference;
use App\Bus\Command;

/**
 * The command of the fixture handler that hands an inbox over and removes the member it handed over from.
 *
 * @extends Command<null>
 */
final readonly class HandOverAndRemoveCommand extends Command
{
    public function __construct(public string $inboxId, public ActorReference $from, public ActorReference $to) {}
}
