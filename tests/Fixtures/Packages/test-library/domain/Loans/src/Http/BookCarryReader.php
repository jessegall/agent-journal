<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Http;

use Acme\TestLibrary\Loans\Broadcasts\BookCarryShown;
use Acme\TestLibrary\Loans\Data\BookCarryData;
use Acme\TestLibrary\Loans\Models\Loan;
use Acme\TestLibrary\Shelves\Events\ShelfEvent;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\PageReader;
use Override;

/**
 * The newest loan as a book on its way; none while nothing was lent.
 *
 * @implements PageReader<Option<BookCarryData>>
 */
final readonly class BookCarryReader implements PageReader
{
    /**
     * {@inheritDoc}
     *
     * @return Option<BookCarryData>
     */
    #[Override]
    public function read(): Option
    {
        return Option::fromValue(Loan::newestFirst()->first())->map(BookCarryData::fromLoan(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(): array
    {
        // A new loan comes with the broadcast. A new shelf brings its ledger, which the page reads itself.
        return [['broadcastName' => '.'.BookCarryShown::nameAt(BookCarryShown::SUBJECT)], ShelfEvent::class];
    }
}
