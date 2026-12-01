<?php

declare(strict_types=1);

namespace Tests\Unit\Profiles;

use App\Support\DomainRegistry;
use App\Values\ProfileBase;
use Tests\TestCase;

/**
 * Profiles is Core: no domain carries it.
 */
final class ProfilesExportsTest extends TestCase
{
    public function test_no_profiles_domain_is_registered_or_autoloaded(): void
    {
        $domains = DomainRegistry::installedClasses(base_path());
        $composer = json_decode(
            (string) file_get_contents(base_path('composer.json')),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        $this->assertSame(
            [],
            array_values(array_filter($domains, fn (string $class) => str_contains($class, 'Profiles'))),
        );
        $this->assertArrayNotHasKey('Domain\\Profiles\\', $composer['autoload']['psr-4']);
        $this->assertSame(
            ['main-agent', 'writing-helper', 'read-only-helper'],
            array_column(ProfileBase::all(), 'key'),
        );
    }
}
