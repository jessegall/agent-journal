<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests;

use App\Engine\Domains\DomainRegistry;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Toolkits\ToolkitsApi;
use Domain\Toolkits\ToolkitsDomain;
use Illuminate\Support\Facades\Schema;

#[Tests(ToolkitsDomain::class)]
final class ToolkitsDomainTest extends EngineTestCase
{
    public function test_the_domain_runs_beside_the_profiles_it_requires_with_its_catalogue_tables(): void
    {
        $classes = array_map(get_class(...), $this->app->make(DomainRegistry::class)->domains());

        $this->assertContains(ToolkitsDomain::class, $classes);
        $this->assertTrue(Schema::hasTable('toolkit_entries'));
        $this->assertTrue(Schema::hasTable('toolkit_revisions'));
    }

    public function test_an_entry_that_is_not_in_the_catalogue_is_not_found(): void
    {
        $this->assertTrue($this->domain(ToolkitsApi::class)->find('01JNOSUCHENTRYAAAAAAAAAAAA')->isEmpty());
    }
}
