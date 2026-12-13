<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\DuplicateShareAlias;

use App\Engine\Domains\DependencyDeclaration;
use App\Deprecated\Domains\Domain;
use App\Deprecated\Records\Contracts\ShareRecordContributor;
use App\Deprecated\Records\Dtos\ShareRecordDefinition;
use Tests\Fixtures\Domains\ShareRegistration\FixtureShareProvider;
use Tests\Fixtures\Domains\ShareRegistration\SharedRecord;

/**
 * Registers a second provider under the records' alias.
 */
final class DuplicateShareAliasDomain extends Domain implements ShareRecordContributor
{
    public function description(): string
    {
        return 'A fixture domain that registers a shareable alias another domain already registered.';
    }

    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }

    public function shareRecords(): array
    {
        return [new ShareRecordDefinition('share-registration.record', SharedRecord::class, FixtureShareProvider::class, [])];
    }
}
