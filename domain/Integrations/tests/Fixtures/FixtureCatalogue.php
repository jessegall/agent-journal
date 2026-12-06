<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Fixtures;

use Tests\Support\Seeding\Contracts\DomainFixtureCatalogue;
use Tests\Support\Seeding\FixtureRegistration;
use Tests\Support\Seeding\TestJournal;

final class FixtureCatalogue implements DomainFixtureCatalogue
{
    public static function register(FixtureRegistration $registration): void
    {
        $registration->register(IntegrationFixtureBuilder::class, fn (TestJournal $journal) => new IntegrationFixtureBuilder($journal));
    }
}
