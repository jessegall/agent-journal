<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans;

use Acme\TestLibrary\Loans\Commands\OpenShelfLedger\OpenShelfLedgerCommand;
use Acme\TestLibrary\Loans\Data\CreateLoanData;
use Acme\TestLibrary\Shelves\Contracts\ShelfOpening;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use Override;

/**
 * Starts the ledger of a new shelf as its first loan.
 */
final readonly class LedgerOnShelfOpening implements ShelfOpening
{
    public function __construct(private CommandBus $commands) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function open(Actor $actor, string $shelfId): void
    {
        $data = CreateLoanData::new($shelfId, __('test_library_loans.ledger'));

        $this->commands->dispatch(new OpenShelfLedgerCommand($data));
    }
}
