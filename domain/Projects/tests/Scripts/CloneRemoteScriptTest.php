<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Scripts;

use Illuminate\Process\Pool;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * How the script reaches a remote, with a Git that only says which protocols it may use, and how it starts a repository
 * without one.
 */
#[TestSubject('domain/Projects/resources/file-transfer/transfer.sh')]
final class CloneRemoteScriptTest extends EngineTestCase
{
    private string $folder = '';

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = storage_path('framework/testing/clone-remote-'.getmypid());

        File::ensureDirectoryExists("{$this->folder}/target");
        File::put("{$this->folder}/git", "#!/bin/sh\necho \"\$GIT_ALLOW_PROTOCOL\" >> '{$this->folder}/protocols'\n");
        File::chmod("{$this->folder}/git", 0755);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);

        parent::tearDown();
    }

    #[TestWith(['https://git.example.com/acme/shop.git', '0', 'https'])]
    #[TestWith(['https://git.example.com/acme/shop.git', '2', 'https:http'])]
    #[TestWith(['http://git.example.com/acme/shop.git', '2', 'https'])]
    public function test_plain_http_is_open_only_for_an_address_that_goes_through_the_journal(
        string $remote,
        string $settings,
        string $protocols,
    ): void {
        Process::env([
            'PATH' => $this->folder.':'.getenv('PATH'),
            'MODE' => 'clone',
            'REMOTE' => $remote,
            'TARGET' => "{$this->folder}/target",
            'GIT_CONFIG_COUNT' => $settings,
        ])->run(['sh', base_path('domain/Projects/resources/file-transfer/transfer.sh')])->throw();

        $this->assertSame("{$protocols}\n", File::get("{$this->folder}/protocols"));
    }

    public function test_starts_at_the_same_moment_make_one_first_commit(): void
    {
        $target = "{$this->folder}/target";
        $environment = ['MODE' => 'clone', 'TARGET' => $target, 'REMOTE' => ''];
        $script = ['sh', base_path('domain/Projects/resources/file-transfer/transfer.sh')];

        $starts = Process::concurrently(static function (Pool $pool) use ($environment, $script): void {
            $pool->env($environment)->command($script);
            $pool->env($environment)->command($script);
            $pool->env($environment)->command($script);
        });

        $commits = Process::path($target)->run(['git', 'rev-list', '--all', '--count'])->throw()->output();

        $this->assertTrue($starts->successful());
        $this->assertSame("1\n", $commits);
    }
}
