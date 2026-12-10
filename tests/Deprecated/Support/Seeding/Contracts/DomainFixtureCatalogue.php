<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Seeding\Contracts;

use Tests\Deprecated\Support\Seeding\FixtureRegistration;

/**
 * A domain's Tests\Fixtures\FixtureCatalogue class: it names the fixture builders the domain offers the journal fixture.
 */
interface DomainFixtureCatalogue
{
    /**
     * Registers each fixture builder of the domain with the journal fixture.
     */
    public static function register(FixtureRegistration $registration): void;
}
