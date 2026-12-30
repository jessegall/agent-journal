<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans;

use Acme\TestLibrary\Loans\Data\CreateLoanData;
use Acme\TestLibrary\Loans\Models\Loan;
use Acme\TestLibrary\Shelves\Contracts\ShelfOpening;
use App\Engine\Actors\Contracts\Actor;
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
