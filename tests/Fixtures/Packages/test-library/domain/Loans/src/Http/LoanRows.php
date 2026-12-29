<?php

declare(strict_types=1);

namespace Extension\TestLibrary\Loans\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Data\ExtensionIcon;
use App\Engine\Domains\Contracts\NavigationRowAddition;
use App\Engine\Domains\NavigationRow;
use App\Engine\Domains\NavigationRowAdditions;
use App\Engine\Records\Attributes\ReloadSignal;
use Extension\TestLibrary\Loans\Events\LoanEvent;
use Extension\TestLibrary\Loans\Models\Loan;
use Extension\TestLibrary\Shelves\Http\ShelfRows;
use Override;

/**
 * The books lent from each shelf, as rows under its row and a number behind it.
 */
#[ReloadSignal(LoanEvent::class)]
final readonly class LoanRows implements NavigationRowAddition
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
        return ShelfRows::KEY;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function additionsFor(Actor $viewer, array $rows): NavigationRowAdditions
    {
        $places = array_flip(array_map(static fn (NavigationRow $row): string => $row->parameters['shelf'] ?? '', $rows));
        $loans = Loan::query()->forActor($viewer)->onShelves(array_keys($places))->limit(self::LOANS_LIMIT)->get();
        $under = [];
        $counts = [];

        foreach ($loans as $loan) {
            $place = $places[$loan->shelf_id];
            $counts[$place] = ($counts[$place] ?? 0) + 1;
            $under[$place][] = new NavigationRow(
                $loan->title,
                new ExtensionIcon('test-library:shelf'),
                'test-library.loans',
                ['loan' => $loan->id],
            );
        }

        return new NavigationRowAdditions(under: $under, counts: $counts);
    }
}
