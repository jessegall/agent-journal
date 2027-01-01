<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Commands\GrantLoan;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Command;

/**
 * Gives a free loan to the agent it was offered to, while it stands as offered; says whether it did.
 *
 * @extends Command<bool>
 */
#[InternalCommand]
final readonly class GrantLoanCommand extends Command
{
    public function __construct(
        public string $loanId,
        public string $actorId,
        public int $holderRevision,
    ) {}
}
