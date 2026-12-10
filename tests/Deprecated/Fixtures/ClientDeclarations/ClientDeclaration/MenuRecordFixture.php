<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\ClientDeclaration;

use App\Deprecated\Http\Navigation\Contracts\MenuRecord;

/**
 * The record a fixture record menu opens on.
 */
final readonly class MenuRecordFixture implements MenuRecord
{
    public function __construct(public string $id) {}

    public function routeValue(): string
    {
        return $this->id;
    }
}
