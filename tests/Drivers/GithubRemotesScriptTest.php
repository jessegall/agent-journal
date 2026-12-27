<?php

declare(strict_types=1);

namespace Tests\Drivers;

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The script that stands before git for the GitHub command line, so it knows the repository of the folder.
 */
#[TestSubject('app/Drivers/resources/journal-gh-git.sh')]
final class GithubRemotesScriptTest extends EngineTestCase
{
    private const string SCRIPT = 'app/Drivers/resources/journal-gh-git.sh';

    /**
     * Stands in for git: it names its arguments, and a remote the way an agent's container shows it.
     */
    private const string GIT = <<<'SH'
        #!/bin/sh
        echo "origin	http://journal:54700/git/github/acme/widgets.git ($*)"
        exit "${TEST_STATUS:-0}"
        SH;

    private string $git = '';

    protected function setUp(): void
    {
        parent::setUp();

        $this->git = sys_get_temp_dir().'/git-'.Str::lower(Str::random(8));

        File::put($this->git, self::GIT);
        File::chmod($this->git, 0755);
    }

    protected function tearDown(): void
    {
        File::delete($this->git);

        parent::tearDown();
    }

    public function test_a_remote_at_the_journal_is_shown_as_the_one_on_github(): void
    {
        $this->assertSame(
            "origin\thttps://github.com/acme/widgets.git (remote -v)\n",
            $this->resultOf(['remote', '-v'])->throw()->output(),
        );
    }

    public function test_every_other_command_goes_on_as_it_is(): void
    {
        $this->assertStringContainsString('http://journal:54700/', $this->resultOf(['fetch', 'origin'])->throw()->output());
    }

    public function test_a_fetch_with_the_logins_emptied_gets_that_of_the_journal_after_them(): void
    {
        $output = $this->resultOf(['-C', '/work', '-c', 'credential.helper=', 'fetch', 'origin', 'a b'])->throw()->output();

        $login = 'credential.http://journal:54700.helper=/usr/local/bin/journal-git-credential';

        $this->assertStringContainsString("(-C /work -c credential.helper= -c {$login} fetch origin a b)", $output);
    }

    public function test_a_folder_without_a_repository_stays_a_failure(): void
    {
        $this->assertSame(128, $this->resultOf(['remote', '-v'], 128)->exitCode());
    }

    /**
     * What the script gives for the arguments, over a git that ends with the status.
     *
     * @param  list<string>  $arguments
     * @param  int  $status
     * @return ProcessResult
     */
    private function resultOf(array $arguments, int $status = 0): ProcessResult
    {
        return Process::env([
            'JOURNAL_REAL_GIT' => $this->git,
            'TEST_STATUS' => (string) $status,
        ])->run(['sh', base_path(self::SCRIPT), ...$arguments]);
    }
}
