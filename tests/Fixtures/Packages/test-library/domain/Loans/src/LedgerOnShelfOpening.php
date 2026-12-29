<?php

declare(strict_types=1);

namespace Extension\TestLibrary\Loans;

use App\Engine\Actors\Contracts\Actor;
use Extension\TestLibrary\Loans\Data\CreateLoanData;
use Extension\TestLibrary\Loans\Models\Loan;
use Extension\TestLibrary\Shelves\Contracts\ShelfOpening;
use Override;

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
