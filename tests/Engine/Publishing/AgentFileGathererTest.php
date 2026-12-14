<?php

declare(strict_types=1);

namespace Tests\Engine\Publishing;

use App\Engine\Publishing\AgentFileGatherer;
use App\Engine\Publishing\Dtos\PublicationPath;
use App\Engine\Publishing\Dtos\PublicationRequest;
use App\Engine\Publishing\Enums\PublicationRoot;
use App\Engine\Publishing\Exceptions\PublicationRefused;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;

#[EngineTest(AgentFileGatherer::class)]
final class AgentFileGathererTest extends EngineTestCase
{
    public function test_an_agent_gets_the_journals_text_once_as_agents_md(): void
    {
        $actor = $this->actor();

        $files = $this->app->make(AgentFileGatherer::class)->filesFor(PublicationRequest::of($actor));
        $destinations = array_map(static fn ($file): string => $file->destination()->key(), $files);

        $this->assertSame(['program_home/AGENTS.md'], $destinations);
        $this->assertNotSame('', $files[0]->contents());
    }

    public function test_a_path_that_leaves_its_folder_or_names_a_private_file_is_refused(): void
    {
        foreach ([
            '/etc/passwd',
            '../AGENTS.md',
            'skills/.git/config',
            '.journal/key',
            'a//b',
            '.credentials.json',
        ] as $path) {
            $this->assertThrows(static fn () => PublicationPath::of(PublicationRoot::ProgramHome, $path), PublicationRefused::class);
        }

        $this->assertSame('program_home/skills/review/SKILL.md', PublicationPath::of(PublicationRoot::ProgramHome, 'skills/review/SKILL.md')->key());
    }
}
