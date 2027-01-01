<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Commands\TakeBackLoan;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Command;

/**
 * Takes a loan back from its holder while that is as it was.
 *
 * @extends Command<null>
 */
#[Atomic]
#[InternalCommand]
final readonly class TakeBackLoanCommand extends Command
{
    public function __construct(
        public string $loanId,
        public string $actorId,
        public int $holderRevision,
    ) {}
}
