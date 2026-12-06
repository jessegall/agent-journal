<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Fixtures;

use Tests\Support\Seeding\Contracts\DomainFixtureCatalogue;
use Tests\Support\Seeding\FixtureRegistration;
use Tests\Support\Seeding\TestJournal;

/**
 * The fixture builders the Memory domain offers the journal fixture.
 */
final class FixtureCatalogue implements DomainFixtureCatalogue
{
    public static function register(FixtureRegistration $registration): void
    {
        $registration->register(MemoryFixtureBuilder::class, fn (TestJournal $journal) => new MemoryFixtureBuilder($journal));
    }
}
