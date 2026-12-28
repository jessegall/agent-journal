<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Two journals somebody develops on one machine, in folders with the same name.
 */
#[TestSubject('.docker/dev/write-settings.sh')]
final class WriteSettingsScriptTest extends EngineTestCase
{
    /**
     * What may never be the same in two journals of one machine.
     */
    private const array OWN = [
        'COMPOSE_PROJECT_NAME',
        'SESSION_COOKIE',
        'APP_KEY',
        'APP_URL',
        'APP_PORT',
        'VITE_PORT',
        'FORWARD_DB_PORT',
        'FORWARD_REDIS_PORT',
        'REVERB_APP_KEY',
        'JOURNAL_DOCKER_SUBNET',
        'JOURNAL_DOCKER_JOURNAL_ADDRESS',
    ];

    private string $home;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->home = sys_get_temp_dir().'/write-settings-'.Str::random(8);

        File::ensureDirectoryExists("{$this->home}/bin");
        $this->addProgram('ip', '');
        $this->addProgram('docker', 'case "$*" in "network ls -q") cat "$HOME/networks" ;; "network inspect"*) echo "${5}" ;; esac');
        $this->takePorts([]);
        File::put("{$this->home}/networks", '');

        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($this->home));
    }

    public function test_two_journals_in_folders_of_one_name_share_nothing(): void
    {
        $this->write('one');
        $first = $this->settingsOf('one');

        $this->takePorts([54702]);
        File::put("{$this->home}/networks", $first['JOURNAL_DOCKER_SUBNET']."\n");
        $this->write('two');
        $second = $this->settingsOf('two');

        $this->assertSame('54700', $first['APP_PORT']);
        $this->assertSame('56700', $second['APP_PORT']);
        $this->assertSame('http://localhost:56700', $second['APP_URL']);
        $this->assertSame([], array_intersect_assoc(
            array_intersect_key($first, array_flip(self::OWN)),
            array_intersect_key($second, array_flip(self::OWN)),
        ));
        $this->assertCount(count(self::OWN), array_intersect_key($second, array_flip(self::OWN)));
        $this->assertFileExists("{$this->home}/two/journal/.credentials.env");
    }

    public function test_settings_that_are_there_are_never_written_over(): void
    {
        $this->write('one');
        $settings = $this->settingsOf('one');

        $this->assertSame(1, $this->write('one', isDone: false)->exitCode());
        $this->assertSame($settings, $this->settingsOf('one'));
    }

    public function test_without_free_ports_nothing_is_written(): void
    {
        $this->takePorts([54700, 56701, 57702, 58703, 59700]);

        $this->assertSame(1, $this->write('one', isDone: false)->exitCode());
        $this->assertFileDoesNotExist("{$this->home}/one/journal/.env");
    }

    /**
     * Runs the script in the folder journal of that parent, with what it reads of the project.
     */
    private function write(string $parent, bool $isDone = true): ProcessResult
    {
        $folder = "{$this->home}/{$parent}/journal";

        foreach (['.docker/dev', 'scripts/lib', 'resources/terminal/lib'] as $part) {
            File::copyDirectory(base_path($part), "{$folder}/{$part}");
        }

        File::copy(base_path('.env.example'), "{$folder}/.env.example");
        File::copy(resource_path('terminal/texts.tsv'), "{$folder}/resources/terminal/texts.tsv");

        $result = Process::env(['HOME' => $this->home, 'PATH' => "{$this->home}/bin:".getenv('PATH'), 'XDG_STATE_HOME' => ''])
            ->run(['sh', "{$folder}/.docker/dev/write-settings.sh"]);

        if ($isDone) {
            $this->assertTrue($result->successful(), $result->errorOutput());
        }

        return $result;
    }

    /**
     * Has something listen on these ports of the machine, and nothing on any other.
     *
     * @param  list<int>  $ports
     */
    private function takePorts(array $ports): void
    {
        $taken = implode('|', array_map(static fn (int $port): string => "*:{$port}", [...$ports, 0]));

        $this->addProgram('curl', "case \"\$*\" in {$taken}) exit 0 ;; esac\nexit 7");
    }

    private function addProgram(string $name, string $script): void
    {
        File::put("{$this->home}/bin/{$name}", "#!/bin/sh\n{$script}\n");
        File::chmod("{$this->home}/bin/{$name}", 0755);
    }

    /**
     * The settings of the journal in that parent, by their names.
     *
     * @return array<string, string>
     */
    private function settingsOf(string $parent): array
    {
        $settings = [];

        foreach (File::lines("{$this->home}/{$parent}/journal/.env") as $line) {
            if (Str::isMatch('/^[A-Z_]+=/', $line)) {
                $settings[Str::before($line, '=')] = Str::after($line, '=');
            }
        }

        return $settings;
    }
}
