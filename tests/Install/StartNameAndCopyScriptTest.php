<?php

declare(strict_types=1);

namespace Tests\Install;

use App\Engine\Testing\EngineTestCase;
use App\Engine\Testing\RecordedDocker;
use Override;

/**
 * The journal command's start: a name chosen on the start screen is kept, and a separate copy is a git worktree of its
 * own in the user's journal folder.
 */
final class StartNameAndCopyScriptTest extends EngineTestCase
{
    /**
     * The name the fixture's start screen gives the chat.
     */
    private const string SAMPLE_CHAT_NAME = 'My chat';

    /**
     * The machine's own git, which a separate copy needs and the world leaves off its PATH.
     */
    private const string GIT_PROGRAM = "#!/bin/sh\nexec /usr/bin/git \"\$@\"\n";

    private RecordedDocker|null $docker = null;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->docker?->stop();

        parent::tearDown();
    }

    public function test_the_name_the_screen_gave_is_kept_and_an_empty_one_gets_the_folder_and_the_time(): void
    {
        $home = $this->runFixture();

        $this->assertSame(self::SAMPLE_CHAT_NAME, trim((string) file_get_contents("{$home}/named")));
        $this->assertStringStartsWith('project ', trim((string) file_get_contents("{$home}/unnamed")));
    }

    public function test_a_separate_copy_is_a_worktree_in_the_journal_folder_of_the_user(): void
    {
        $home = $this->runFixture();

        $copy = trim((string) file_get_contents("{$home}/copy"));

        $this->assertStringContainsString('/.local/share/journal/worktrees/project-', $copy);
        $this->assertSame('true', trim((string) file_get_contents("{$home}/copy-is-worktree")));
    }

    /**
     * Runs the fixture and gives the home folder it wrote its files in.
     */
    private function runFixture(): string
    {
        $this->docker = RecordedDocker::missing();

        $this->docker->addProgram('git', self::GIT_PROGRAM);

        $run = $this->docker->run(dirname(__DIR__).'/Fixtures/TerminalMenu/start-name-and-copy.sh', ['RELEASE' => dirname(__DIR__, 2)]);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);

        return $this->docker->home;
    }
}
