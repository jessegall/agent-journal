<?php

declare(strict_types=1);

namespace Tests\Tools;

use Illuminate\Support\Facades\File;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * AGENTS.md, which every agent that works on the journal reads, is made from the guidelines in .ai/guidelines.
 */
#[TestSubject('AGENTS.md')]
final class GuidelinesFileTest extends EngineTestCase
{
    public function test_it_holds_every_guideline_as_it_is_now(): void
    {
        $agents = File::get(base_path('AGENTS.md'));

        foreach (File::allFiles(base_path('.ai/guidelines')) as $guideline) {
            $this->assertTrue(
                str_contains($agents, trim($guideline->getContents())),
                "AGENTS.md is older than {$guideline->getRelativePathname()}: run composer guidelines.",
            );
        }
    }
}
