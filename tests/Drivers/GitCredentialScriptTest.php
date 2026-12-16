<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\AgentImageBuilder;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Engine\Testing\Attributes\ScriptTest;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

/**
 * The script in the agent image that answers Git's request for a login by asking the journal, run for real with a curl
 * that plays the journal.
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

    /**
     * The sample request.
     */
    private const string SAMPLE_REQUEST = "protocol=https\nhost=github.com\n";

    /**
     * The sample login.
     */
    private const string SAMPLE_LOGIN = "username=x-access-token\npassword=a-fake-login\n";

    public function test_the_journals_response_is_what_git_reads_and_the_token_never_shows_in_the_arguments(): void
    {
        $folder = $this->world(self::SAMPLE_LOGIN);

        $result = $this->request($folder, 'get', self::SAMPLE_TOKEN);

        $this->assertSame(0, $result->exitCode());
        $this->assertSame(self::SAMPLE_LOGIN, $result->output());
        $this->assertStringNotContainsString(self::SAMPLE_TOKEN, File::get("{$folder}/arguments"));
        $this->assertStringContainsString(self::SAMPLE_TOKEN, File::get("{$folder}/standard-input"));
        $this->assertStringContainsString('http://journal.test/integrations/git/credentials', File::get("{$folder}/arguments"));
    }

    public function test_without_an_response_from_the_journal_git_gets_nothing(): void
    {
        $folder = $this->world('');

        $result = $this->request($folder, 'get', self::SAMPLE_TOKEN);

        $this->assertSame(0, $result->exitCode());
        $this->assertSame('', $result->output());
    }

    public function test_an_agent_without_a_token_never_requests(): void
    {
        $folder = $this->world(self::SAMPLE_LOGIN);

        $result = $this->request($folder, 'get', '');

        $this->assertSame('', $result->output());
        $this->assertFileDoesNotExist("{$folder}/arguments");
    }

    public function test_git_telling_it_to_store_or_erase_a_login_does_nothing(): void
    {
        $folder = $this->world(self::SAMPLE_LOGIN);

        $this->assertSame('', $this->request($folder, 'store', self::SAMPLE_TOKEN)->output());
        $this->assertSame('', $this->request($folder, 'erase', self::SAMPLE_TOKEN)->output());
        $this->assertFileDoesNotExist("{$folder}/arguments");
    }

    public function test_the_image_wires_the_script_for_github_only_and_holds_no_token(): void
    {
        $image = $this->app->make(AgentImageBuilder::class)->imageFor($this->app->make(AccountProviderRegistry::class)->all()[0]);
        $dockerfile = File::get($image->dockerfile());

        $this->assertStringContainsString('credential.https://github.com.helper /usr/local/bin/journal-git-credential', $dockerfile);
        $this->assertStringNotContainsString('JOURNAL_TOKEN', $dockerfile);
        $this->assertFileEquals(base_path(self::SCRIPT), "{$image->contextFolder()}/journal-git-credential.sh");
    }

    /**
     * A folder with the journal's address file and a curl that records what it was given and prints the answer.
     */
    private function world(string $response): string
    {
        $folder = storage_path('framework/testing/git-credential-'.Str::ulid());

        File::ensureDirectoryExists("{$folder}/bin");

        File::put("{$folder}/origin", "http://journal.test\n");
        File::put("{$folder}/answer", $response);
        File::put("{$folder}/bin/curl", "#!/bin/sh\nprintf '%s\\n' \"\$*\" > \"{$folder}/arguments\"\ncat > \"{$folder}/standard-input\"\ncat \"{$folder}/answer\"\n");

        chmod("{$folder}/bin/curl", 0755);

        return $folder;
    }

    /**
     * Runs the script as Git does for the action, with the token in the environment of the agent.
     */
    private function request(string $folder, string $action, string $token): ProcessResult
    {
        return Process::env([
            'PATH' => "{$folder}/bin:/usr/bin:/bin",
            'JOURNAL_ORIGIN_FILE' => "{$folder}/origin",
            'JOURNAL_TOKEN' => $token,
        ])->input(self::SAMPLE_REQUEST)->run([
            'sh',
            base_path(self::SCRIPT),
            $action,
        ]);
    }
}
