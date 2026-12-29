<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('.docker/dev/restart-on-change.sh')]
final class RestartOnChangeScriptTest extends EngineTestCase
{
    /**
     * The folders the watcher looks in.
     */
    private const array WATCHED_FOLDERS = ['app', 'domain', 'config', 'routes', 'database'];

    public function test_with_hot_reload_on_a_changed_file_starts_the_command_again_only_after_the_running_one_ended(): void
    {
        $folder = $this->makeCheckout();

        File::put("{$folder}/.env", "JOURNAL_HOT_RELOAD=yes\n");

        $this->watch($folder, 'change-a-file.sh');

        $this->assertSame(['started', 'ended', 'started', 'ended'], file("{$folder}/events", FILE_IGNORE_NEW_LINES));

        File::deleteDirectory($folder);
    }

    public function test_with_hot_reload_switched_off_only_an_update_starts_the_command_again(): void
    {
        $folder = $this->makeCheckout();

        File::put("{$folder}/.env", "JOURNAL_HOT_RELOAD=yes\n");
        File::put("{$folder}/storage/installation/requests/hot-reload", "off\n");

        $this->watch($folder, 'update-after-an-edit.sh');

        $this->assertSame(
            ['started', 'edited', 'ended', 'started', 'ended'],
            file("{$folder}/events", FILE_IGNORE_NEW_LINES),
        );

        File::deleteDirectory($folder);
    }

    public function test_a_look_that_finds_nothing_starts_no_program_but_the_pause(): void
    {
        $folder = $this->makeCheckout();

        File::ensureDirectoryExists("{$folder}/bin");

        foreach (['cat', 'sed', 'tail', 'find', 'grep', 'sleep'] as $program) {
            $script = "#!/bin/sh\necho {$program} >> '{$folder}/programs'\nexec /bin/sleep 0.05\n";

            File::put("{$folder}/bin/{$program}", $script);

            File::chmod("{$folder}/bin/{$program}", 0755);
        }

        File::put("{$folder}/storage/installation/requests/hot-reload", "off\n");

        Process::path($folder)
            ->env(['PATH' => "{$folder}/bin:".getenv('PATH')])
            ->run(['timeout', '1', 'sh', base_path('.docker/dev/restart-on-change.sh'), 'php', '-r', 'usleep(3000000);']);

        $started = file("{$folder}/programs", FILE_IGNORE_NEW_LINES);

        $this->assertGreaterThan(5, count($started));
        $this->assertSame(['sleep'], array_values(array_unique(array_slice($started, 3))));

        File::deleteDirectory($folder);
    }

    /**
     * A new folder with the folders the watcher looks in, a lock file and the requests folder.
     */
    private function makeCheckout(): string
    {
        $folder = sys_get_temp_dir().'/watcher-'.Str::random(8);

        foreach (self::WATCHED_FOLDERS as $watched) {
            File::ensureDirectoryExists("{$folder}/{$watched}");
        }

        File::ensureDirectoryExists("{$folder}/storage/installation/requests");

        File::put("{$folder}/composer.lock", '{}');

        return $folder;
    }

    /**
     * Runs the watcher over the slow command in the folder, driven by the fixture of that name, and asserts it ended well.
     */
    private function watch(string $folder, string $fixture): void
    {
        $result = Process::path($folder)
            ->env([
                'POLL_SECONDS' => '0.1',
                'QUIET_SECONDS' => '0.1',
            ])
            ->timeout(20)
            ->run([
                'sh',
                base_path("tests/Fixtures/Development/{$fixture}"),
                base_path('.docker/dev/restart-on-change.sh'),
                base_path('tests/Fixtures/Development/slow-command.sh'),
            ]);

        $this->assertTrue($result->successful(), $result->errorOutput());
    }
}
