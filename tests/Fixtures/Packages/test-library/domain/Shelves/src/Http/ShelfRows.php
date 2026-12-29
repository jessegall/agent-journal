<?php

declare(strict_types=1);

namespace Extension\TestLibrary\Shelves\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Data\ExtensionIcon;
use App\Engine\Domains\Contracts\NavigationRowSource;
use App\Engine\Domains\NavigationRow;
use App\Engine\Records\Attributes\ReloadSignal;
use Extension\TestLibrary\Shelves\Events\ShelfEvent;
use Extension\TestLibrary\Shelves\Models\Shelf;
use Override;

/**
 * A row in the side navigation for each shelf of the viewer.
 */
#[ReloadSignal(ShelfEvent::class)]
final readonly class ShelfRows implements NavigationRowSource
{
    public const string KEY = 'test-library-shelves.shelves';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return self::KEY;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function rowsFor(Actor $viewer): array
    {
        $shelves = Shelf::query()->forActor($viewer)->newestFirst()->limit(NavigationRow::LIMIT + 1)->get();

        return $shelves->map(static fn (Shelf $shelf): NavigationRow => new NavigationRow(
            $shelf->title,
            new ExtensionIcon('test-library:shelf'),
            'test-library.shelves',
            ['shelf' => $shelf->id],
        ))->values()->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function listRoute(): string
    {
        return 'test-library.shelves';
    }
}
