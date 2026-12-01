<?php

declare(strict_types=1);

namespace Tests\Support\Installation;

use Dotenv\Dotenv;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

/**
 * A developer's checkout in a temporary folder, holding the project's own local host scripts and the agent image's
 * folder in a real git repository, or its recording script, whose Docker and Go are mocks: scripts/local-host.sh and
 * scripts/record-scenarios.sh run in it for real and reach no real Docker.
 */
final readonly class MockCheckout
{
    private const array SCRIPTS = [
        'scripts/local-host.sh',
        'scripts/machine-host.sh',
        'scripts/dev-watch-host.sh',
        'scripts/prepare-hook-test-database.sh',
    ];

    private const array FOLDERS = [
        'scripts/lib',
        'scripts/local-host',
        'scripts/machine-host',
        '.docker/helper',
        '.docker/app',
        '.docker/drivers',
    ];

    private const array RECORDING_SCRIPTS = [
        'scripts/record-scenarios.sh',
        'scripts/record-project-relay.py',
        'resources/recordings/scenarios/claude-code/terminal-turn.json',
    ];

    // A user's home and temporary folder whose names hold spaces, as a machine value a recording fakes may.
    private const string RECORDING_HOME = 'home of a user';

    private const string RECORDING_TEMPORARY = 'temporary files';

    // What the scripts write into the checkout and git does not hold, as in the project's own .gitignore.
    private const string IGNORED = ".env*\n/images\n/.build\n/secrets\n";

    public MockDocker $docker;

    private function __construct(private string $folder)
    {
        $this->docker = new MockDocker("{$folder}/mock");
    }

    /**
     * A checkout with every file committed and nothing set up yet: no image, no contained settings, no host.
     */
    public static function withLocalHostScripts(): self
    {
        $checkout = self::withFolders('home');

        foreach (self::SCRIPTS as $script) {
            File::ensureDirectoryExists(dirname($checkout->path($script)));
            File::copy(base_path($script), $checkout->path($script));
        }

        foreach (self::FOLDERS as $folder) {
            File::copyDirectory(base_path($folder), $checkout->path($folder));
        }

        $checkout->write('programs/runner/cmd/journal-runner/main.go', "package main\n");
        $checkout->write('docs/accounts/docker-images.json', "{\"images\": []}\n");
        $checkout->write('composer.json', "{}\n");
        $checkout->write('composer.lock', "{}\n");
        $checkout->write('.gitignore', self::IGNORED);
        $checkout->write('.env', "APP_PORT=54700\n");
        $checkout->git('init', '--quiet');
        $checkout->git('add', '--all');
        $checkout->git('commit', '--quiet', '--message', 'checkout');

        return $checkout;
    }

    /**
     * A checkout holding the recording script, its relay and the claude-code/terminal-turn scenario, whose local host
     * already runs.
     */
    public static function withRecordingScript(): self
    {
        $checkout = self::withFolders(self::RECORDING_HOME, self::RECORDING_TEMPORARY);

        foreach ([...self::RECORDING_SCRIPTS, 'scripts/lib/settings.sh'] as $script) {
            File::ensureDirectoryExists(dirname($checkout->path($script)));
            File::copy(base_path($script), $checkout->path($script));
        }

        File::ensureDirectoryExists($checkout->path('storage/recordings'));

        return $checkout;
    }

    /**
     * Runs scripts/record-scenarios.sh with the arguments given, as a developer does from the checkout's root, with
     * the temporary folder named with its closing slash as macOS names it.
     */
    public function runRecording(string ...$arguments): Process
    {
        $run = new Process(['sh', 'scripts/record-scenarios.sh', ...$arguments], $this->path(''), [
            ...$this->docker->environment(),
            'HOME' => $this->recordingHome(),
            'TMPDIR' => $this->recordingTemporaryFolder().'/',
        ]);
        $run->run();

        return $run;
    }

    public function recordingHome(): string
    {
        return "{$this->folder}/".self::RECORDING_HOME;
    }

    public function recordingTemporaryFolder(): string
    {
        return "{$this->folder}/".self::RECORDING_TEMPORARY;
    }

    /**
     * Runs scripts/local-host.sh with the options given, as a developer does from the checkout's root.
     */
    public function runLocalHost(string ...$options): Process
    {
        $run = new Process(['sh', 'scripts/local-host.sh', ...$options], $this->path(''), [
            ...$this->docker->environment(),
            'HOME' => "{$this->folder}/home",
        ]);
        $run->run();

        return $run;
    }

    /**
     * Runs scripts/machine-host.sh, as a developer does from the checkout's root to host agents on the Mac itself.
     */
    public function runMachineHost(): Process
    {
        $run = new Process(['sh', 'scripts/machine-host.sh'], $this->path(''), [
            ...$this->docker->environment(),
            'HOME' => $this->home(),
        ]);
        $run->run();

        return $run;
    }

    /**
     * The home folder the scripts run with, beside the checkout.
     */
    public function home(): string
    {
        return "{$this->folder}/home";
    }

    /**
     * Every call the mock launchctl was asked for, with its arguments.
     *
     * @return list<string>
     */
    public function launchctlCalls(): array
    {
        return $this->callsIn('launchctl-calls.log');
    }

    /**
     * Every call of a program the mock go built, by its name and arguments.
     *
     * @return list<string>
     */
    public function programCalls(): array
    {
        return $this->callsIn('program-calls.log');
    }

    /**
     * Writes a file of the checkout, left uncommitted as a developer's change is.
     */
    public function write(string $path, string $content): void
    {
        File::ensureDirectoryExists(dirname($this->path($path)));
        File::put($this->path($path), $content);
    }

    /**
     * Makes the database's answer about the host an error, as a broken check of it prints.
     */
    public function breakHostCheck(): void
    {
        File::put("{$this->docker->folder}/host-unreadable", '');
    }

    /**
     * Makes the database forget every host, as a database made again does.
     */
    public function forgetHosts(): void
    {
        File::put("{$this->docker->folder}/host-gone", '');
    }

    /**
     * The value the checkout's .env gives the setting, or nothing.
     */
    public function setting(string $name): string
    {
        return Dotenv::parse(File::get($this->path('.env')))[$name] ?? '';
    }

    /**
     * The references of every image the checkout's image record holds.
     *
     * @return list<string>
     */
    public function recordedImages(): array
    {
        return array_column(File::json($this->path('docs/accounts/docker-images.json'))['images'], 'reference');
    }

    public function hostSecret(): string
    {
        return trim(File::get($this->path('secrets/journal_host_secret')));
    }

    /**
     * Every build the mock Go was asked for, with its arguments.
     *
     * @return list<string>
     */
    public function goBuilds(): array
    {
        return $this->callsIn('go-calls.log');
    }

    /**
     * The lines a mock recorded in its log in the mock's folder, none when it was never called.
     *
     * @return list<string>
     */
    private function callsIn(string $log): array
    {
        $file = "{$this->docker->folder}/{$log}";

        return File::exists($file) ? array_values(array_filter(explode("\n", File::get($file)))) : [];
    }

    public function remove(): void
    {
        File::deleteDirectory($this->folder);
    }

    /**
     * A checkout of no files yet in a folder of its own, with the mock's folder and the parts named beside it.
     */
    private static function withFolders(string ...$parts): self
    {
        $token = getenv('TEST_TOKEN') ?: 'alone';
        $checkout = new self(sys_get_temp_dir()."/checkout-{$token}-".bin2hex(random_bytes(6)));

        foreach (['checkout', 'mock', ...$parts] as $part) {
            File::makeDirectory("{$checkout->folder}/{$part}", 0o755, true);
        }

        return $checkout;
    }

    private function path(string $path): string
    {
        return rtrim("{$this->folder}/checkout/{$path}", '/');
    }

    private function git(string ...$arguments): void
    {
        $identity = ['-c', 'user.name=Test', '-c', 'user.email=test@journal.test'];
        new Process(['git', ...$identity, ...$arguments], $this->path(''))->mustRun();
    }
}
