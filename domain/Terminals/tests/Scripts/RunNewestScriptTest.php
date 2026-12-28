<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Terminals/resources/terminal/run-newest.sh')]
final class RunNewestScriptTest extends EngineTestCase
{
    /**
     * The folder with the clients of the machine.
     */
    private string $clients;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->clients = sys_get_temp_dir()."/journal's clients ".Str::random(8);

        File::ensureDirectoryExists($this->clients);
        File::copy(base_path('domain/Terminals/resources/terminal/run-newest.sh'), "{$this->clients}/run-newest.sh");

        $this->install('old');

        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($this->clients));
    }

    #[TestWith(['bash'])]
    #[TestWith(['dash'])]
    public function test_a_terminal_that_runs_takes_the_hook_of_a_later_client(string $shell): void
    {
        $command = $this->commandOf('hook.sh');

        $this->assertSame("old {$this->clients}/old one two\n", $this->outputOf($shell, $command));

        $this->install('new');

        $this->assertSame("new {$this->clients}/new one two\n", $this->outputOf($shell, $command));
    }

    public function test_it_goes_on_with_its_own_client_when_the_newest_is_gone_or_lacks_the_script(): void
    {
        File::put("{$this->clients}/current", "gone\n");

        $this->assertSame("old {$this->clients}/old one two\n", $this->outputOf('sh', $this->commandOf('hook.sh')));

        File::delete("{$this->clients}/current");

        $this->assertSame("old {$this->clients}/old one two\n", $this->outputOf('sh', $this->commandOf('hook.sh')));
    }

    #[TestWith(['claude'])]
    #[TestWith(['codex'])]
    public function test_a_running_terminal_uses_the_new_clients_reader_and_driver_facts(string $driver): void
    {
        $this->install('new');

        foreach (['old', 'new'] as $client) {
            File::put("{$this->clients}/{$client}/{$driver}-context-usage.jq", "\"{$client} usage\"\n");
            File::put("{$this->clients}/{$client}/{$driver}-hook-facts.sh", "echo {$client} facts\n");
        }

        File::put("{$this->clients}/new/hook.sh", <<<'SH'
            jq -n -r -f "$JOURNAL_CONTEXT_USAGE_READER"
            facts=${JOURNAL_CONTEXT_USAGE_READER%context-usage.jq}hook-facts.sh
            . "$facts"
            SH);

        $environment = [
            'JOURNAL_BUNDLE' => "{$this->clients}/old",
            'JOURNAL_CONTEXT_USAGE_READER' => "{$this->clients}/old/{$driver}-context-usage.jq",
        ];

        $this->assertSame("new usage\nnew facts\n", $this->outputOf('sh', $this->commandOf('hook.sh'), $environment));
    }

    public function test_a_reader_outside_the_client_is_left_alone(): void
    {
        $this->install('new');
        File::put("{$this->clients}/new/hook.sh", "printf '%s\\n' \"\$JOURNAL_CONTEXT_USAGE_READER\"\n");
        File::put("{$this->clients}/new/claude-context-usage.jq", 'new');
        $reader = "{$this->clients}/elsewhere/claude-context-usage.jq";
        $environment = [
            'JOURNAL_BUNDLE' => "{$this->clients}/old",
            'JOURNAL_CONTEXT_USAGE_READER' => $reader,
        ];

        $this->assertSame("{$reader}\n", $this->outputOf('sh', $this->commandOf('hook.sh'), $environment));
    }

    public function test_a_client_that_lies_elsewhere_names_its_own_script(): void
    {
        File::delete("{$this->clients}/run-newest.sh");

        $this->assertStringNotContainsString('run-newest.sh', $this->commandOf('hook.sh'));
        $this->assertSame("old  one two\n", $this->outputOf('sh', $this->commandOf('hook.sh'), []));
    }

    public function test_a_terminal_whose_user_chose_always_takes_the_client_its_journal_sent_and_no_other_does(): void
    {
        $folder = "{$this->clients}/journals/https---journal-example";
        $origin = "{$this->clients}/origin";
        $environment = ['JOURNAL_BUNDLE' => "{$this->clients}/old", 'JOURNAL_ORIGIN_FILE' => $origin];

        File::ensureDirectoryExists("{$folder}/sent");
        File::put("{$folder}/sent/hook.sh", "echo sent \"\$@\"\n");
        File::put("{$folder}/current", "sent\n");
        File::put("{$folder}/always", "https://journal.example\n");

        File::put($origin, "https://journal.example\n");
        $this->assertSame("sent one two\n", $this->outputOf('sh', $this->commandOf('hook.sh'), $environment));

        // Another address that gives the same name of a folder.
        File::put($origin, "https://journal-example\n");
        $this->assertStringStartsWith('old ', $this->outputOf('sh', $this->commandOf('hook.sh'), $environment));
    }

    public function test_the_file_among_the_sent_clients_follows_them_only_while_the_user_chose_always(): void
    {
        $folder = "{$this->clients}/journals/https---journal-example";
        $origin = "{$this->clients}/origin";

        File::ensureDirectoryExists("{$folder}/sent");
        File::copy("{$this->clients}/run-newest.sh", "{$folder}/run-newest.sh");
        File::put("{$folder}/sent/hook.sh", "echo sent\n");
        File::put("{$folder}/current", "sent\n");
        File::put("{$folder}/always", "https://journal.example\n");
        File::put($origin, "https://journal.example\n");

        $run = fn (): string => Process::env([
            'JOURNAL_BUNDLE' => "{$this->clients}/old",
            'JOURNAL_ORIGIN_FILE' => $origin,
        ])->run(['sh', "{$folder}/run-newest.sh", 'hook.sh'])->throw()->output();

        $this->assertSame("sent\n", $run());

        File::delete("{$folder}/always");

        $this->assertStringStartsWith('old ', $run());
    }

    public function test_it_starts_no_program_to_find_the_newest(): void
    {
        $bin = "{$this->clients}/bin";
        $folder = "{$this->clients}/journals/https---journal-example-54700";

        File::ensureDirectoryExists($bin);
        File::link('/bin/sh', "{$bin}/sh");
        File::ensureDirectoryExists("{$folder}/sent");
        File::put("{$folder}/sent/hook.sh", "echo sent \"\$@\"\n");
        File::put("{$folder}/current", "sent\n");
        File::put("{$folder}/always", "https://journal.example:54700\n");
        File::put("{$this->clients}/origin", "https://journal.example:54700\n");

        $result = Process::env([
            'PATH' => $bin,
            'JOURNAL_BUNDLE' => "{$this->clients}/old",
            'JOURNAL_ORIGIN_FILE' => "{$this->clients}/origin",
        ])->run(['/bin/sh', "{$this->clients}/run-newest.sh", 'hook.sh', 'one'])->throw();

        $this->assertSame("sent one\n", $result->output());
        $this->assertSame('', $result->errorOutput());
    }

    /**
     * Puts a client on the machine whose hook prints its name, its folder and what it was given, and makes it the newest.
     */
    private function install(string $name): void
    {
        File::ensureDirectoryExists("{$this->clients}/{$name}");
        File::put("{$this->clients}/{$name}/hook.sh", "echo {$name} \"\${JOURNAL_BUNDLE:-}\" \"\$@\"\n");
        File::put("{$this->clients}/current", "{$name}\n");
    }

    /**
     * The command the settings of a driver get for the script, in a terminal of the old client.
     */
    private function commandOf(string $script): string
    {
        $library = base_path('domain/Terminals/resources/terminal/lib/newest-script.sh');

        return Process::env(['JOURNAL_BUNDLE' => "{$this->clients}/old"])
            ->run(['sh', '-c', '. "$1"; print_script_command "$2"', 'sh', $library, $script])
            ->throw()
            ->output();
    }

    /**
     * Runs the command as the driver does and gives what it printed.
     *
     * @param  string  $shell
     * @param  string  $command
     * @param  array<string, string>|null  $environment
     * @return string
     */
    private function outputOf(string $shell, string $command, array|null $environment = null): string
    {
        return Process::env($environment ?? ['JOURNAL_BUNDLE' => "{$this->clients}/old"])
            ->run([$shell, '-c', "{$shell} {$command} one two"])
            ->throw()
            ->output();
    }
}
