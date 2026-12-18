<?php

declare(strict_types=1);

namespace Tests\Drivers\Claude;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;

#[Tests(ClaudeAccountProvider::class)]
final class ClaudeAccountProviderTest extends EngineTestCase
{
    private const string ADDRESS = 'https://claude.ai/oauth/authorize?code=true&client_id=fake';

    public function test_the_address_is_found_in_a_coloured_prompt(): void
    {
        $challenge = new ClaudeAccountProvider()->loginChallengeIn("\e[2K\e[1mOpen:\e[0m\r\n\e[34m".self::ADDRESS."\e[0m\r\n");

        $this->assertSame(self::ADDRESS, $challenge->get()->url);
        $this->assertTrue($challenge->get()->code->isEmpty());
    }

    public function test_a_prompt_without_the_address_gives_no_challenge(): void
    {
        $this->assertTrue(new ClaudeAccountProvider()->loginChallengeIn("\e[1mStarting\e[0m")->isEmpty());
    }

    public function test_it_names_the_instruction_files_its_program_reads(): void
    {
        $files = new ClaudeAccountProvider()->instructionFiles();

        $this->assertSame(['CLAUDE.md', '.claude/CLAUDE.md'], $files->files);
        $this->assertTrue($files->readsEveryFile);
        $this->assertSame(4, $files->importDepth);
    }

    public function test_it_names_its_own_flag_that_skips_permission_questions(): void
    {
        $this->assertSame('--dangerously-skip-permissions', new ClaudeAccountProvider()->skipPermissionsFlag()->get());
        $this->assertSame('--dangerously-skip-permissions', new ClaudeAccountProvider()->skipFlagWhen(true)->get());
        $this->assertTrue(new ClaudeAccountProvider()->skipFlagWhen(false)->isEmpty());
    }
}
