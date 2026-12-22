<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\AgentImageBuilder;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Tests\Support\Attributes\ScriptTest;
use Tests\Support\EngineTestCase;

/**
 * The script in the agent image that gives Git the token of its run for the journal's own address.
 *
 * @see AgentImageBuilder
 */
#[ScriptTest('app/Drivers/resources/journal-git-credential.sh')]
final class GitCredentialScriptTest extends EngineTestCase
{
    /**
     * The script.
     */
    private const string SCRIPT = 'app/Drivers/resources/journal-git-credential.sh';

    /**
     * The sample token.
     */
    private const string SAMPLE_TOKEN = 'a-run-token-for-the-test';

    public function test_git_gets_the_token_of_the_run(): void
    {
        $this->assertSame("username=journal\npassword=".self::SAMPLE_TOKEN."\n", $this->outputFor('get', self::SAMPLE_TOKEN));
    }

    public function test_git_in_a_background_process_also_names_the_process(): void
    {
        $expected = "username=process-7\npassword=".self::SAMPLE_TOKEN."\n";

        $this->assertSame($expected, $this->outputFor('get', self::SAMPLE_TOKEN, ['JOURNAL_PROCESS' => 'process-7']));
    }

    public function test_without_a_run_git_gets_nothing(): void
    {
        $this->assertSame('', $this->outputFor('get', ''));
    }

    public function test_git_telling_it_to_store_or_erase_a_login_does_nothing(): void
    {
        $this->assertSame('', $this->outputFor('store', self::SAMPLE_TOKEN));
        $this->assertSame('', $this->outputFor('erase', self::SAMPLE_TOKEN));
    }

    public function test_the_image_sends_git_for_github_through_the_journal_and_holds_no_token(): void
    {
        $this->app->instance(DockerService::class, new SeenDocker());
        $image = $this->app->make(AgentImageBuilder::class)->imageFor($this->app->make(AccountProviderRegistry::class)->all()[0]);
        $dockerfile = File::get($image->dockerfile());

        $this->assertStringContainsString('url.http://journal:54700/git/github/.insteadOf https://github.com/', $dockerfile);
        $this->assertStringContainsString('credential.http://journal:54700.helper /usr/local/bin/journal-git-credential', $dockerfile);
        $this->assertStringNotContainsString('JOURNAL_TOKEN', $dockerfile);
        $this->assertFileEquals(base_path(self::SCRIPT), "{$image->contextFolder()}/journal-git-credential.sh");
    }

    /**
     * What the script prints for the action of Git.
     *
     * @param  string  $action
     * @param  string  $token
     * @param  array<string, string>  $environment
     * @return string
     */
    private function outputFor(string $action, string $token, array $environment = []): string
    {
        return Process::env([
            ...$environment,
            'JOURNAL_TOKEN' => $token,
        ])->run(['sh', base_path(self::SCRIPT), $action])->throw()->output();
    }
}
