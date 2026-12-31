<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Support;

use Domain\Terminals\Files\TerminalBundle;
use Illuminate\Support\Facades\File;

/**
 * Lays out the terminal waiter as the bundle holds it, beside the wake file of a driver, for a script test.
 */
trait BundlesWaiter
{
    use BundlesTerminalPrograms;

    /**
     * The libraries a driver file reads.
     */
    private const array START_LIBRARIES = [
        'lib/claude-login.sh',
        'lib/claude-settings.sh',
        'lib/newest-script.sh',
        'lib/project-instructions.sh',
        'lib/project-skills.sh',
        'lib/project-tools-commands.sh',
        'lib/session-folder.sh',
    ];

    /**
     * The path of the waiter in a bundle folder inside the folder, with the process runner and the driver's wake file beside it.
     */
    private function waiterIn(string $folder, string $driver): string
    {
        $bundle = "{$folder}/bundle";

        File::ensureDirectoryExists("{$bundle}/lib/wake");

        $this->bundleTerminalPrograms($bundle);

        File::copy(base_path('domain/Terminals/resources/terminal/wait-for-work.sh'), "{$bundle}/wait-for-work.sh");
        File::copy(base_path('domain/Terminals/resources/terminal/run-process.sh'), "{$bundle}/run-process.sh");
        File::copy(base_path('domain/Terminals/resources/terminal/give-way.sh'), "{$bundle}/give-way.sh");

        File::copy(base_path('resources/terminal/lib/texts.sh'), "{$bundle}/lib/texts.sh");
        File::copy(base_path('resources/terminal/texts.tsv'), "{$bundle}/texts.tsv");
        File::copy(base_path('resources/terminal/lib/end-programs.sh'), "{$bundle}/lib/end-programs.sh");
        File::copy(base_path('resources/terminal/lib/end-orphans.sh'), "{$bundle}/lib/end-orphans.sh");
        File::copy(base_path('resources/terminal/lib/container-programs.sh'), "{$bundle}/lib/container-programs.sh");
        File::copy(base_path('resources/terminal/lib/command-times.sh'), "{$bundle}/lib/command-times.sh");
        File::copy(base_path('resources/terminal/lib/command-memory.sh'), "{$bundle}/lib/command-memory.sh");
        File::copy(base_path('resources/terminal/lib/journal-programs.sh'), "{$bundle}/lib/journal-programs.sh");
        File::copy(base_path('resources/terminal/lib/signed-request.sh'), "{$bundle}/lib/signed-request.sh");
        File::copy(base_path('resources/terminal/lib/left-ends.sh'), "{$bundle}/lib/left-ends.sh");
        File::copy(base_path('resources/terminal/end-commands.sh'), "{$bundle}/end-commands.sh");

        File::copy(
            base_path('domain/Terminals/resources/terminal/lib/processor-times.sh'),
            "{$bundle}/lib/processor-times.sh",
        );

        File::copy(
            base_path('domain/Terminals/resources/terminal/lib/machine-memory.sh'),
            "{$bundle}/lib/machine-memory.sh",
        );

        File::copy(base_path('domain/Terminals/resources/terminal/lib/digest.sh'), "{$bundle}/lib/digest.sh");
        File::copy(base_path('domain/Terminals/resources/terminal/lib/headless.sh'), "{$bundle}/lib/headless.sh");

        File::copy(
            base_path('domain/Terminals/resources/terminal/lib/answer-headers.sh'),
            "{$bundle}/lib/answer-headers.sh",
        );

        File::copy(
            base_path('domain/Terminals/resources/terminal/lib/running-chats.sh'),
            "{$bundle}/lib/running-chats.sh",
        );

        File::copy(
            base_path('domain/Terminals/resources/terminal/lib/machine-mark.sh'),
            "{$bundle}/lib/machine-mark.sh",
        );

        File::copy(
            base_path('domain/Terminals/resources/terminal/lib/journal-updates.sh'),
            "{$bundle}/lib/journal-updates.sh",
        );

        File::copy(
            base_path("resources/terminal-drivers/{$driver}/lib/wake/{$driver}.sh"),
            "{$bundle}/lib/wake/{$driver}.sh",
        );

        if ($driver === 'claude') {
            File::copy(
                base_path('domain/Terminals/resources/terminal/lib/newest-script.sh'),
                "{$bundle}/lib/newest-script.sh",
            );

            File::copy(
                base_path('resources/terminal-drivers/claude/lib/claude-settings.sh'),
                "{$bundle}/lib/claude-settings.sh",
            );
        }

        $this->addDriverFiles($bundle);

        return "{$bundle}/wait-for-work.sh";
    }

    /**
     * Adds the files a driver is prepared and started with, as the journal bundles them.
     */
    private function addDriverFiles(string $bundle): void
    {
        foreach (app(TerminalBundle::class)->contents() as $path => $contents) {
            $isStartFile = preg_match('#^(lib/(drivers|sign-ins)/|commands/|[^/]+\.(json|toml|jq|md)$)#', $path) === 1
                || in_array($path, self::START_LIBRARIES, true);

            if ($isStartFile && ! File::exists("{$bundle}/{$path}")) {
                File::ensureDirectoryExists(dirname("{$bundle}/{$path}"));

                File::put("{$bundle}/{$path}", $contents);
            }
        }
    }
}
