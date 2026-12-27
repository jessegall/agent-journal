<?php

declare(strict_types=1);

namespace Tests\Engine\Drivers;

use Illuminate\Support\Facades\File;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\Process\Process;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('app/Drivers/resources/session-fetch/fetch-session.sh')]
final class FetchSessionScriptTest extends EngineTestCase
{
    private const string SESSION_ID = '0f9c2d1e-6a55-4a7f-9a55-0c1d2e3f4a5b';

    private string $root;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->root = storage_path('framework/testing/accounts-'.uniqid());

        config(['journal.accounts.root' => $this->root]);

        File::ensureDirectoryExists("{$this->root}/one/sessions");

        $this->beforeApplicationDestroyed(fn (): bool => File::deleteDirectory($this->root));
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
}
