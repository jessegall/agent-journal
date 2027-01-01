<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Commands\PauseLoan;

use Acme\TestLibrary\Loans\Models\Loan;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Contracts\AgentsApi;

#[Handles(PauseLoanCommand::class)]
final readonly class PauseLoanHandler extends CommandHandler
{
    public function __construct(private AgentsApi $agents) {}

    /**
     * Pauses the work or has it go on.
     */
    public function handle(PauseLoanCommand $command, Loan $loan): void
    {
        $loan->pause($command->reason);
        $this->agents->goalPauseChanged(RecordReference::to(Loan::class, $loan->id));
    }
}
