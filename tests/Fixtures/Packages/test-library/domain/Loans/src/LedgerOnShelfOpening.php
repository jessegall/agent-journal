<?php

declare(strict_types=1);

namespace TestLibrary\Loans;

use App\Engine\Actors\Contracts\Actor;
use Override;
use TestLibrary\Loans\Data\CreateLoanData;
use TestLibrary\Loans\Models\Loan;
use TestLibrary\Shelves\Contracts\ShelfOpening;

/**
 * Starts the ledger of a new shelf as its first loan.
 */
final readonly class LedgerOnShelfOpening implements ShelfOpening
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function open(Actor $actor, string $shelfId): void
    {
        Loan::create($actor, CreateLoanData::new($shelfId, __('test_library_loans.ledger')));
    }
}
