<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\MissingShareCapability;

use App\Engine\Domains\DependencyDeclaration;
use App\Deprecated\Domains\Domain;
use App\Deprecated\Records\Contracts\ShareRecordContributor;
use App\Deprecated\Records\Dtos\ShareRecordDefinition;
use Tests\Fixtures\Domains\ShareRegistration\FixtureShareProvider;

/**
 * Registers a record type whose relation needs a capability no record advertises.
 */
final class MissingShareCapabilityDomain extends Domain implements ShareRecordContributor
{
    public function description(): string
    {
        return 'A fixture domain whose shareable record names an unknown capability.';
    }

    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }

    public function shareRecords(): array
    {
        return [new ShareRecordDefinition('missing-share-capability.record', UnmatchedShareRecord::class, FixtureShareProvider::class, [])];
    }
}
