<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Commands\BeginLoanStart;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Command;

/**
 * Notes that the agent had a turn with the loans it has.
 *
 * @extends Command<null>
 */
#[InternalCommand]
final readonly class BeginLoanStartCommand extends Command
{
    public function __construct(public string $actorId) {}
}
