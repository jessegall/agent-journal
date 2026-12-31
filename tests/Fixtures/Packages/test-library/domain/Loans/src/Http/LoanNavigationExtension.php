<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Http;

use Acme\TestLibrary\Loans\Events\LoanEvent;
use Acme\TestLibrary\Loans\Models\Loan;
use Acme\TestLibrary\Shelves\Http\ShelfNavigationSource;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Data\ExtensionIcon;
use App\Engine\Domains\Contracts\NavigationRowAddition;
use App\Engine\Domains\NavigationRow;
use App\Engine\Domains\NavigationRowAdditions;
use App\Engine\Records\Attributes\ReloadSignal;
use Override;

/**
 * The books lent from each shelf, as rows under its row and a number behind it.
 */
#[ReloadSignal(LoanEvent::class)]
final readonly class LoanNavigationExtension implements NavigationRowAddition
{
    /**
     * The most loans read for the shelves that show.
     */
    private const int LOANS_LIMIT = 200;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return ShelfNavigationSource::KEY;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function additionsFor(Actor $viewer, array $items): NavigationRowAdditions
    {
        $positions = array_flip(array_map(static fn (NavigationRow $item): string => $item->parameters['shelf'] ?? '', $items));
        $loans = Loan::query()->forActor($viewer)->onShelves(array_keys($positions))->limit(self::LOANS_LIMIT)->get();
        $under = [];
        $counts = [];

        foreach ($loans as $loan) {
            $position = $positions[$loan->shelf_id];
            $counts[$position] = ($counts[$position] ?? 0) + 1;
            $under[$position][] = new NavigationRow(
                $loan->title,
                new ExtensionIcon('test-library:shelf'),
                'test-library.loans',
                ['loan' => $loan->id],
            );
        }

        return new NavigationRowAdditions(under: $under, counts: $counts);
    }
}
