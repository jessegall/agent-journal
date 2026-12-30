<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Scripts;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The guides of a project on their way to a copy, run for real by a shell.
 */
#[TestSubject('domain/Projects/resources/checkout/lib/agent-guides.sh')]
final class AgentGuidesScriptTest extends EngineTestCase
{
    /**
     * Copies one guide and looks through the skills, as a terminal does.
     */
    private const string COPY = <<<'SH'
        . "$1"
        copy_agent_guides "$2/project" "$2/copy" "copy CLAUDE.md
        skills skills" terminal
        SH;

    public function test_a_folder_without_git_keeps_its_guides_and_no_complaint_of_git_shows(): void
    {
        $folder = storage_path('framework/testing/guides-'.Str::ulid());
        $script = base_path('domain/Projects/resources/checkout/lib/agent-guides.sh');

        $this->beforeApplicationDestroyed(static fn (): bool => File::deleteDirectory($folder));

        File::makeDirectory("{$folder}/project/skills/journal-old", recursive: true);
        File::makeDirectory("{$folder}/copy");
        File::put("{$folder}/project/CLAUDE.md", 'the guidelines');

        // Without a ceiling Git would find the repository of the journal itself above the folder.
        $result = Process::env(['GIT_CEILING_DIRECTORIES' => $folder])
            ->run(['sh', '-c', self::COPY, 'sh', $script, $folder]);

        $this->assertTrue($result->successful());
        $this->assertSame('', $result->errorOutput());
        $this->assertDirectoryExists("{$folder}/project/skills/journal-old");
        $this->assertFileDoesNotExist("{$folder}/copy/CLAUDE.md");
    }
}
