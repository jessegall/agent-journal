<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Commands\ReleaseLoanStart;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Command;

/**
 * Frees a loan whose new agent never began, once the journal gives up on it.
 *
 * @extends Command<bool>
 */
#[Atomic]
#[InternalCommand]
final readonly class ReleaseLoanStartCommand extends Command
{
    public function __construct(
        public string $loanId,
        public string $actorId,
    ) {}
}
