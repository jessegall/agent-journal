<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\FrontendDomainBoundary;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * The browser code keeps the domain boundary: a domain imports only its own files, other domains' exports and the
 * shared folders, and core imports no domain's files or generated types (owner 52652, 52654).
 */
final class FrontendDomainBoundaryTest extends TestCase
{
    #[TimeLimit(seconds: 10, reason: 'It reads every script file of the shell and the domains.')]
    public function test_every_import_of_the_project_keeps_the_domain_boundary(): void
    {
        $this->assertNoResults(FrontendDomainBoundary::ofProject(base_path())->faults(), 'Import it through an export: ');
    }

    public function test_reaching_into_a_domain_and_reading_its_output_are_refused(): void
    {
        $boundary = new FrontendDomainBoundary(base_path('tests/Fixtures/FrontendBoundary'), [
            'notes' => 'domain/Notes/resources/js',
            'shelves' => 'domain/Shelves/resources/js',
        ]);
        $imports = array_map(fn (string $fault) => array_slice(explode(': ', $fault), 0, 2), $boundary->faults());

        $this->assertSame([
            ['domain/Notes/resources/js/pages/NoteList.vue', '../../../../Shelves/resources/js/Bookcase.vue'],
            ['domain/Notes/resources/js/pages/NoteList.vue', '@/generated/types/core'],
            ['domain/Notes/resources/js/pages/NoteList.vue', '@domain/shelves/pages/Bookcase.vue'],
            ['resources/js/pages/Home.vue', '@domain/notes/pages/NoteList.vue'],
            ['resources/js/pages/Home.vue', '@generated/types/notes'],
        ], $imports);
    }
}
