<?php

declare(strict_types=1);

namespace Tests\Engine\Drivers;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Drivers\Accounts\Exceptions\AccountRefused;
use App\Engine\Drivers\Accounts\LoginFileWriter;
use Illuminate\Support\Facades\File;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\Process\Process;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(LoginFileWriter::class)]
final class FetchSessionTest extends EngineTestCase
{
    private const string SESSION_ID = '0f9c2d1e-6a55-4a7f-9a55-0c1d2e3f4a5b';

    private string $root;

    private SeenDocker $docker;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->docker = new SeenDocker();

        $this->app->instance(DockerService::class, $this->docker);

        $this->root = storage_path('framework/testing/accounts-'.uniqid());

        config(['journal.accounts.root' => $this->root]);

        File::ensureDirectoryExists("{$this->root}/one/sessions");

        $this->beforeApplicationDestroyed(fn (): bool => File::deleteDirectory($this->root));
    }

    public function test_the_accounts_that_have_transcripts_are_read_and_only_the_new_one_is_written(): void
    {
        $this->assertTrue($this->fetch(['one', 'two', 'three'], 'two'));

        $start = $this->docker->startedContainers[0];

        $this->assertSame(self::SESSION_ID, $start->environment->valueOf('SESSION_ID')->get());
        $this->assertTrue($start->isOffline);

        $this->assertSame(
            [['/target', false], ['/accounts/one', true]],
            array_map(static fn (Mount $mount): array => [$mount->target, $mount->isReadOnly], $start->mounts),
        );
    }

    public function test_a_session_no_account_has_is_told(): void
    {
        $this->docker->exitCode = 3;

        $this->assertFalse($this->fetch(['one'], 'two'));
    }

    public function test_a_copy_that_fails_is_refused_and_not_taken_for_a_lost_session(): void
    {
        $this->docker->exitCode = 1;

        $this->expectException(AccountRefused::class);

        $this->fetch(['one'], 'two');
    }

    /**
     * @param  string  $folder  where the program keeps the transcript
     * @param  string  $file  how it names it
     */
    #[TestWith(['-projects-scratch', '%s.jsonl'])]
    #[TestWith(['2026/12/26', 'rollout-2026-12-26T10-00-00-%s.jsonl'])]
    public function test_the_newest_transcript_goes_over_an_older_one_with_the_folder_beside_it(
        string $folder,
        string $file,
    ): void {
        $name = sprintf($file, self::SESSION_ID);

        $this->write("accounts/one/{$folder}/{$name}", 'old', 100);
        $this->write("accounts/three/{$folder}/{$name}", 'newest', 300);
        $this->write("accounts/three/{$folder}/".self::SESSION_ID.'/tool-results/one.txt', 'result', 300);
        $this->write("accounts/three/{$folder}/other.jsonl", 'of another agent', 400);
        $this->write("target/{$folder}/{$name}", 'older', 200);

        $this->assertSame(0, $this->runScript());
        $this->assertSame('newest', File::get("{$this->root}/target/{$folder}/{$name}"));
        $this->assertFileExists("{$this->root}/target/{$folder}/".self::SESSION_ID.'/tool-results/one.txt');
        $this->assertFileDoesNotExist("{$this->root}/target/{$folder}/other.jsonl");
    }

    public function test_a_newest_transcript_that_stands_there_already_is_left_alone(): void
    {
        $name = self::SESSION_ID.'.jsonl';

        $this->write("accounts/one/-work/{$name}", 'old', 100);
        $this->write("target/-work/{$name}", 'newest', 300);

        $this->assertSame(0, $this->runScript());
        $this->assertSame('newest', File::get("{$this->root}/target/-work/{$name}"));
    }

    public function test_the_script_says_when_no_account_has_the_session(): void
    {
        $this->write('accounts/one/-work/other.jsonl', 'of another agent', 100);
        File::ensureDirectoryExists("{$this->root}/target");

        $this->assertSame(3, $this->runScript());
    }

    /**
     * How the script of the container ends on the folders of the test.
     */
    private function runScript(): int
    {
        $script = new Process(['sh', base_path('app/Drivers/resources/session-fetch/fetch-session.sh')], env: [
            'ACCOUNTS' => "{$this->root}/accounts",
            'TARGET' => "{$this->root}/target",
            'SESSION_ID' => self::SESSION_ID,
        ]);

        return $script->run();
    }

    private function write(string $path, string $text, int $writtenAt): void
    {
        File::ensureDirectoryExists(dirname("{$this->root}/{$path}"));
        File::put("{$this->root}/{$path}", $text);
        touch("{$this->root}/{$path}", 1_800_000_000 + $writtenAt);
    }

    /**
     * Whether the session of the test is found in the accounts for the new one.
     *
     * @param  list<string>  $accountIds
     * @param  string  $newAccountId
     */
    private function fetch(array $accountIds, string $newAccountId): bool
    {
        return $this->app->make(LoginFileWriter::class)->fetchSession(self::SESSION_ID, $accountIds, $newAccountId);
    }
}
