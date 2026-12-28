<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Scripts;

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The agents command run for real without a terminal: nobody can say yes there, and stopping works without the journal.
 */
#[TestSubject('domain/Projects/resources/terminal/agents.sh')]
final class AgentsScriptTest extends EngineTestCase
{
    /**
     * The address of a journal nothing answers at.
     */
    private const string ORIGIN = 'http://127.0.0.1:9';

    private string $home;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $root = sys_get_temp_dir().'/agents-'.Str::random(8);

        foreach (['bin', 'project/.journal/server', 'client/lib'] as $folder) {
            File::ensureDirectoryExists("{$root}/{$folder}");
        }

        $this->home = (string) realpath($root);

        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($this->home));

        $scripts = base_path('domain/Projects/resources/terminal');

        File::copy(base_path('tests/Fixtures/Terminals/docker-stand-in.sh'), "{$this->home}/bin/docker");
        File::chmod("{$this->home}/bin/docker", 0755);
        File::put("{$this->home}/bin/systemctl", "#!/bin/sh\n");
        File::chmod("{$this->home}/bin/systemctl", 0755);

        File::copyDirectory("{$scripts}/folder-work", "{$this->home}/client/folder-work");
        File::copy("{$scripts}/agents.sh", "{$this->home}/client/agents.sh");
        File::copy("{$scripts}/lib/agent-folders.sh", "{$this->home}/client/lib/agent-folders.sh");
        File::copy("{$scripts}/lib/run-locked.sh", "{$this->home}/client/lib/run-locked.sh");
        File::copy(dirname($scripts).'/checkout/lib/plain-settings.sh', "{$this->home}/client/lib/plain-settings.sh");
        File::copy(base_path('resources/terminal/lib/texts.sh'), "{$this->home}/client/lib/texts.sh");
        File::copy(base_path('resources/terminal/lib/signed-request.sh'), "{$this->home}/client/lib/signed-request.sh");
        File::copy(base_path('resources/terminal/texts.tsv'), "{$this->home}/client/texts.tsv");

        File::put("{$this->home}/project/.journal/server/key", str_repeat('b', 64)."\n");

        $this->linkTo(self::ORIGIN);
    }

    public function test_agents_are_never_allowed_without_a_terminal(): void
    {
        $result = $this->agents('allow');

        $this->assertSame(1, $result->exitCode());
        $this->assertSame($this->text('no_terminal'), $result->errorOutput());
        $this->assertFileDoesNotExist($this->noted());
    }

    public function test_an_address_that_is_not_secure_is_refused(): void
    {
        $this->linkTo('http://journal.test');

        $result = $this->agents('allow');

        $this->assertSame($this->text('unsafe_address', ['address' => 'http://journal.test']), $result->errorOutput());
    }

    public function test_the_folders_are_listed_without_their_keys(): void
    {
        $this->assertSame($this->text('none'), $this->agents('status')->output());

        $this->note("{$this->home}/project");

        $expected = $this->text('folder', [
            'folder' => "{$this->home}/project",
            'address' => self::ORIGIN,
            'image' => 'an-image',
        ]);

        $this->assertSame($expected, $this->agents('status')->output());
    }

    public function test_stopping_ends_the_work_here_also_when_the_journal_does_not_answer(): void
    {
        $this->note('/another/project');
        $this->note("{$this->home}/project");

        $result = $this->agents('stop');

        $this->assertTrue($result->successful());
        $this->assertSame('/another/project'."\t".self::ORIGIN."\tan-image\tkey\n", File::get($this->noted()));
        $this->assertSame(1, $this->agents('stop')->exitCode());
    }

    public function test_stopping_leaves_the_work_of_another_journal_in_the_folder_alone(): void
    {
        $this->note("{$this->home}/project");
        $this->agents('stop');

        $looks = File::lines("{$this->home}/docker.log")->filter(str_starts_with(?, 'ps '))->values()->all();

        $this->assertSame([
            "ps --quiet --filter label=journal.folder={$this->home}/project --filter label=journal.origin=".self::ORIGIN,
        ], $looks);
    }

    /**
     * Runs the agents command in the project without a terminal.
     */
    private function agents(string $command): ProcessResult
    {
        return Process::env([
            'HOME' => $this->home,
            'XDG_DATA_HOME' => "{$this->home}/data",
            'PATH' => "{$this->home}/bin:".getenv('PATH'),
            'DOCKER_LOG' => "{$this->home}/docker.log",
            'JOURNAL_BUNDLE' => "{$this->home}/client",
            'JOURNAL_PROJECT_ROOT' => "{$this->home}/project",
            'JOURNAL_SERVER_FOLDER' => "{$this->home}/project/.journal/server",
        ])->run(['setsid', '--wait', 'sh', "{$this->home}/client/agents.sh", $command]);
    }

    /**
     * Notes the folder as one agents may work in, as the command does after a yes.
     */
    private function note(string $folder): void
    {
        $script = '. "$0" && note_agent_folder "$1" "$2" an-image key';

        Process::env(['XDG_DATA_HOME' => "{$this->home}/data"])
            ->run(['sh', '-c', $script, "{$this->home}/client/lib/agent-folders.sh", $folder, self::ORIGIN])
            ->throw();
    }

    /**
     * Writes the address of the journal the project is linked to.
     */
    private function linkTo(string $origin): void
    {
        File::put("{$this->home}/project/.journal/server/origin", "{$origin}\n");
    }

    /**
     * The file that holds the folders agents may work in.
     */
    private function noted(): string
    {
        return "{$this->home}/data/journal/agents/folders";
    }

    /**
     * The line the command prints for the text.
     *
     * @param  string  $name
     * @param  array<string, string>  $values
     * @return string
     */
    private function text(string $name, array $values = []): string
    {
        return __("projects.terminal_texts.agents.{$name}", $values)."\n";
    }
}
