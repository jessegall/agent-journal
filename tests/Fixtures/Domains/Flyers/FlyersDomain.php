<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\Flyers;

use App\Records\Contracts\ShareRecordContributor;
use App\Records\Dtos\ShareRecordDefinition;
use App\Domains\Domain;
use App\Support\NamespaceExports;
use Tests\Fixtures\Domains\Pamphlets\PamphletShareProvider;

/**
 * Registers a record type whose relation needs a capability no record advertises.
 */
final class FlyersDomain extends Domain implements ShareRecordContributor
{
    public function description(): string
    {
        return 'A fixture domain whose shareable record names an unknown capability.';
    }

    public function requires(): array
    {
        return [];
    }

    public function exports(): NamespaceExports
    {
        return NamespaceExports::make()->build();
    }

    public function shareRecords(): array
    {
        return [new ShareRecordDefinition('flyers.flyer', Flyer::class, PamphletShareProvider::class, [])];
    }
}
