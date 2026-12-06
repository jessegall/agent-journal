<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\FrontendDomainBoundary;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * The browser code keeps the domain boundary: a domain imports only its own files, other domains' exports and the
 * shared folders, and core imports no domain's files or generated types.
 */
final class FrontendDomainBoundaryTest extends TestCase
{
    #[TimeLimit(seconds: 10, reason: 'It reads every script file of the shell and the domains.')]
    public function test_every_import_of_the_project_keeps_the_domain_boundary(): void
    {
        $this->assertNoResults(FrontendDomainBoundary::forProject(base_path())->faults(), 'Import it through an export: ');
    }

    public function test_reaching_into_a_domain_and_reading_its_output_are_refused(): void
    {
        $boundary = new FrontendDomainBoundary(base_path('tests/Fixtures/FrontendBoundary'), [
            'importing-domain' => 'domain/ImportingDomain/resources/js',
            'imported-domain' => 'domain/ImportedDomain/resources/js',
        ]);
        $imports = array_map(fn (string $fault) => array_slice(explode(': ', $fault), 0, 2), $boundary->faults());

        $this->assertSame([
            ['domain/ImportingDomain/resources/js/pages/ImportPage.vue', '../../../../ImportedDomain/resources/js/PrivatePanel.vue'],
            ['domain/ImportingDomain/resources/js/pages/ImportPage.vue', '@/generated/types/core'],
            ['domain/ImportingDomain/resources/js/pages/ImportPage.vue', '@domain/imported-domain/pages/PrivatePanel.vue'],
            ['resources/js/pages/Home.vue', '@domain/importing-domain/pages/ImportPage.vue'],
            ['resources/js/pages/Home.vue', '@generated/types/importing-domain'],
        ], $imports);
    }
}
