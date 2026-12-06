<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\Leaflets;

use App\Records\Contracts\ShareRecordContributor;
use App\Records\Dtos\ShareRecordDefinition;
use App\Domains\Domain;
use App\Support\NamespaceExports;
use Tests\Fixtures\Domains\Pamphlets\Pamphlet;
use Tests\Fixtures\Domains\Pamphlets\PamphletShareProvider;

/**
 * Registers a second provider under the pamphlets' alias.
 */
final class LeafletsDomain extends Domain implements ShareRecordContributor
{
    public function description(): string
    {
        return 'A fixture domain that registers a shareable alias another domain already registered.';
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
        return [new ShareRecordDefinition('pamphlets.pamphlet', Pamphlet::class, PamphletShareProvider::class, [])];
    }
}
