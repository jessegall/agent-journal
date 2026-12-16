<?php

declare(strict_types=1);

namespace Tests\Install;

use App\Engine\Testing\EngineTestCase;
use App\Engine\Testing\RecordedDocker;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * A chat's program folder, run for real through the launcher: it lies in the project's own .journal, the program loads
 * only that folder's settings, and the project's skills are copied into it without touching the project's folders.
 */
final class ChatFolderScriptTest extends EngineTestCase
{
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

    public function test_claude_runs_in_a_chat_folder_of_the_project_with_only_the_journals_settings(): void
    {
        $home = $this->startIn('claude');
        $arguments = explode("\n", trim((string) file_get_contents("{$home}/args"), "\n"));
        $config = "{$home}/project/.journal/server/chats/chatone";

        $this->assertContains("config={$config}", $arguments);
        $this->assertSame('user', $arguments[(int) array_search('--setting-sources', $arguments, true) + 1]);
        $this->assertFileExists("{$config}/settings.json");
        $this->assertSame("mine\n", file_get_contents("{$config}/skills/mine/SKILL.md"));
        $this->assertDirectoryDoesNotExist("{$home}/.local/state/journal");
    }

    /**
     * @return array<string, array{string}>
     */
    public static function codexSkillFolders(): array
    {
        return [
            'agents' => [
                'shared',
            ],
            'codex' => [
                'coded',
            ],
        ];
    }

    #[DataProvider('codexSkillFolders')]
    public function test_codex_gets_the_projects_skills_in_its_chat_folder(string $skill): void
    {
        $home = $this->startIn('codex');
        $config = "{$home}/project/.journal/server/chats/chatone";

        $this->assertSame("{$skill}\n", file_get_contents("{$config}/skills/{$skill}/SKILL.md"));
        $this->assertContains("config={$config}", explode("\n", trim((string) file_get_contents("{$home}/args"), "\n")));
    }

    public function test_the_project_skill_folders_stay_as_they_were(): void
    {
        $home = $this->startIn('claude');

        $this->assertSame(['SKILL.md'], array_values(array_diff(scandir("{$home}/project/.claude/skills/mine") ?: [], [
            '.',
            '..',
        ])));
    }

    /**
     * Starts the program in a project with skills and gives the home the run used.
     *
     * @param  string  $program
     * @return string
     */
    private function startIn(string $program): string
    {
        $this->docker = RecordedDocker::missing();

        $this->docker->run(dirname(__DIR__).'/Fixtures/TerminalMenu/chat-folder.sh', [
            'RELEASE' => dirname(__DIR__, 2),
            'PROGRAM' => $program,
        ]);

        return $this->docker->home;
    }
}
