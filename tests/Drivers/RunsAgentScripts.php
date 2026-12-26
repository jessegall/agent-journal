<?php

declare(strict_types=1);

namespace Tests\Drivers;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\Support\Terminal\LimitsOrphans;

/**
 * Runs the scripts of the agent image for real, in a folder with mock programs on its path.
 */
trait RunsAgentScripts
{
    use LimitsOrphans;

    private const string SCRIPTS = 'app/Drivers/resources';

    /**
     * A folder with the segment script on its path, an origin, and a curl that writes down its calls.
     */
    private function scriptFolder(): string
    {
        $folder = sys_get_temp_dir().'/process-script-'.Str::random(8);

        File::ensureDirectoryExists("{$folder}/bin");

        File::put("{$folder}/origin", "http://journal.test\n");
        File::put("{$folder}/bin/curl", "#!/bin/sh\n{ printf '%s ' \"\$@\"; cat; echo; } >> \"{$folder}/curl.log\"\n");

        File::copy(base_path(self::SCRIPTS.'/journal-command-executor.sh'), "{$folder}/bin/journal-command-executor");
        File::copyDirectory(base_path('resources/terminal/lib'), "{$folder}/lib");
        File::copy(base_path('resources/terminal/end-commands.sh'), "{$folder}/end-commands.sh");

        foreach (File::directories(resource_path('terminal-drivers')) as $driver) {
            File::copyDirectory("{$driver}/lib/staying", "{$folder}/lib/staying");
        }

        File::copy(base_path(self::SCRIPTS.'/journal-line-reporter.sh'), "{$folder}/bin/journal-line-reporter");

        File::chmod("{$folder}/bin/curl", 0755);
        File::chmod("{$folder}/bin/journal-command-executor", 0755);

        $this->limitOrphansTo($folder, 'a program no test runs');

        $this->beforeApplicationDestroyed(static fn () => File::deleteDirectory($folder));

        return $folder;
    }

    /**
     * What the scripts find in an agent's container.
     *
     * @param  string  $folder
     * @return array<string, string>
     */
    private function environmentIn(string $folder): array
    {
        return [
            'PATH' => "{$folder}/bin:".getenv('PATH'),
            'JOURNAL_BUNDLE' => $folder,
            'JOURNAL_ORIGIN_FILE' => "{$folder}/origin",
            'JOURNAL_SIGNALS_FILE' => "{$folder}/signals",
            'JOURNAL_TOKEN' => 'the-token',
        ];
    }

    /**
     * Makes the mock curl write its calls into a pipe, so reading them waits for each call as it comes, never a time.
     */
    private function pipeCalls(string $folder): void
    {
        posix_mkfifo("{$folder}/curl.log", 0600);
    }

    /**
     * Puts a command of that name before those of the machine.
     */
    private function addCommand(string $folder, string $name, string $body): void
    {
        File::put("{$folder}/bin/{$name}", "#!/bin/sh\n{$body}\n");
        File::chmod("{$folder}/bin/{$name}", 0755);
    }
}
