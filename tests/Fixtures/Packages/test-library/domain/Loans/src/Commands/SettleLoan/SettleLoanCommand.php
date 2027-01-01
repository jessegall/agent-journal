<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Commands\SettleLoan;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Command;

/**
 * Wakes the holder of a loan it left open, or takes back one it was woken for.
 *
 * @extends Command<null>
 */
#[Atomic]
#[InternalCommand]
final readonly class SettleLoanCommand extends Command
{
    public function __construct(
        public string $loanId,
        public string $actorId,
        public int $holderRevision,
    ) {}
}
