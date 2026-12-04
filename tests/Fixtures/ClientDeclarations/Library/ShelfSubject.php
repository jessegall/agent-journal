<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\Library;

use App\Http\Navigation\Contracts\MenuRecord;

/**
 * The shelf a fixture record menu opens on.
 */
final readonly class ShelfSubject implements MenuRecord
{
    public function __construct(public string $id) {}

    public function routeValue(): string
    {
        return $this->id;
    }
}
