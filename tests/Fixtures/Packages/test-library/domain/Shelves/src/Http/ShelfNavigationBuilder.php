<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Shelves\Http;

use Acme\TestLibrary\Shelves\Models\Shelf;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Data\ExtensionIcon;
use App\Engine\Domains\NavigationRow;

/**
 * Reads the side navigation rows for a viewer's shelves.
 */
final readonly class ShelfNavigationBuilder
{
    /**
     * Gives one row per visible shelf, newest first.
     *
     * @param  Actor  $viewer
     * @param  int  $offset  how many of them to pass over
     * @return list<NavigationRow>
     */
    public function after(Actor $viewer, int $offset): array
    {
        $shelves = Shelf::query()->forActor($viewer)
            ->newestFirst()
            ->passingOver($offset)
            ->limit(NavigationRow::LIMIT + 1)
            ->get();

        return $shelves->map(static fn (Shelf $shelf): NavigationRow => new NavigationRow(
            $shelf->title,
            new ExtensionIcon('test-library:shelf'),
            'test-library.shelves',
            ['shelf' => $shelf->id],
        ))->values()->all();
    }
}
