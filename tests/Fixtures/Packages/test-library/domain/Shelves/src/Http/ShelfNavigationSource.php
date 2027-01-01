<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Shelves\Http;

use Acme\TestLibrary\Shelves\Events\ShelfEvent;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\NavigationRowSource;
use App\Engine\Records\Attributes\ReloadSignal;
use Override;

/**
 * A row in the side navigation for each shelf of the viewer.
 */
#[ReloadSignal(ShelfEvent::class)]
final readonly class ShelfNavigationSource implements NavigationRowSource
{
    public const string KEY = 'test-library-shelves.shelves';

    public function __construct(private ShelfNavigationBuilder $builder) {}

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
        return $this->builder->after($viewer, $offset);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function withChildren(Actor $viewer, array $items): array
    {
        return $items;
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
