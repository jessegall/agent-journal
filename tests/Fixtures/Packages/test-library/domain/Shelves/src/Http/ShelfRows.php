<?php

declare(strict_types=1);

namespace TestLibrary\Shelves\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\NavigationRowSource;
use App\Engine\Records\Attributes\ReloadSignal;
use Override;
use TestLibrary\Shelves\Events\ShelfEvent;

/**
 * A row in the side navigation for each shelf of the viewer.
 */
#[ReloadSignal(ShelfEvent::class)]
final readonly class ShelfRows implements NavigationRowSource
{
    public const string KEY = 'test-library-shelves.shelves';

    public function __construct(private ShelfRowReader $rows) {}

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
    public function rowsFor(Actor $viewer, int $offset = 0): array
    {
        return $this->rows->read($viewer, $offset);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function withChildren(Actor $viewer, array $rows): array
    {
        return $rows;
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
