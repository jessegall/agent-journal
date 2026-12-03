<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Fixtures;

use Tests\Support\Seeding\Contracts\DomainFixtures;
use Tests\Support\Seeding\FixtureRegistration;
use Tests\Support\Seeding\TestJournal;

final class Fixtures implements DomainFixtures
{
    public static function register(FixtureRegistration $registration): void
    {
        $registration->register(IntegrationFixtures::class, fn (TestJournal $journal) => new IntegrationFixtures($journal));
    }
}
