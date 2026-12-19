<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Testing\Attributes\ScriptTest;
use App\Engine\Testing\EngineTestCase;
use App\Engine\Testing\RecordedDocker;
use Override;

#[ScriptTest('domain/Terminals/resources/terminal/lib/connection-check.sh')]
final class LeftoverLoginsScriptTest extends EngineTestCase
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

    public function test_remove_on_the_screen_removes_the_folders_it_listed(): void
    {
        $docker = $this->worldWithOldLogin();

        $run = $docker->run($this->script(), [
            'RELEASE' => dirname(__DIR__, 4),
            'CHOICE' => 'remove',
        ]);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertSame(['leftover-logins'], file("{$docker->home}/shown", FILE_IGNORE_NEW_LINES));
        $this->assertSame(["{$docker->home}/project/.journal/server/chat-1"], $this->listedFolders($docker));
        $this->assertDirectoryDoesNotExist("{$docker->home}/project/.journal/server/chat-1");
    }

    public function test_keeping_them_leaves_the_folders_where_they_are(): void
    {
        $docker = $this->worldWithOldLogin();

        $run = $docker->run($this->script(), [
            'RELEASE' => dirname(__DIR__, 4),
            'CHOICE' => 'keep',
        ]);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertDirectoryExists("{$docker->home}/project/.journal/server/chat-1");
    }

    public function test_a_folder_with_the_login_file_of_any_program_is_listed(): void
    {
        foreach ($this->app->make(AccountProviderRegistry::class)->all() as $provider) {
            $docker = $this->worldWithOldLogin($provider->loginFile());

            $run = $docker->run($this->script(), [
                'RELEASE' => dirname(__DIR__, 4),
                'CHOICE' => 'keep',
            ]);

            $this->assertSame(0, $run->exitCode, $run->errorOutput);
            $this->assertSame(["{$docker->home}/project/.journal/server/chat-1"], $this->listedFolders($docker));
        }
    }

    /**
     * The folders the screen was given to list.
     *
     * @param  RecordedDocker  $docker
     * @return list<string>
     */
    private function listedFolders(RecordedDocker $docker): array
    {
        $values = json_decode((string) file_get_contents("{$docker->home}/values"), true, flags: JSON_THROW_ON_ERROR);

        return array_column($values['folders'], 'folder');
    }

    /**
     * A project whose journal folder holds a chat folder of the earlier layout with a login in it.
     */
    private function worldWithOldLogin(string $loginFile = 'auth.json'): RecordedDocker
    {
        $this->docker = RecordedDocker::missing();

        mkdir("{$this->docker->home}/project/.journal/server/chat-1", 0755, true);

        touch("{$this->docker->home}/project/.journal/server/chat-1/{$loginFile}");

        return $this->docker;
    }

    /**
     * The script that runs the question.
     */
    private function script(): string
    {
        return dirname(__DIR__, 4).'/tests/Fixtures/TerminalMenu/leftover-logins.sh';
    }
}
