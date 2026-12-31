<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Tests\Support\RecordedDocker;

/**
 * Gives a recorded Docker world a checkout of a commit and a git that reads it.
 */
trait MakesCommitCheckouts
{
    private const string COMMIT = 'cccccccccccccccccccccccccccccccccccccccc';

    private function giveCommit(RecordedDocker $docker): void
    {
        $files = "{$docker->home}/commit";

        File::ensureDirectoryExists("{$files}/app");
        File::ensureDirectoryExists("{$docker->home}/releases/".self::COMMIT);
        File::put("{$files}/.dockerignore", "*\n!app\n");
        File::put("{$files}/app/one.php", 'one');

        $docker->addExecutable('git', <<<'SH'
            #!/bin/sh
            case $3 in
                rev-parse) echo cccccccccccccccccccccccccccccccccccccccc ;;
                archive) tar -cf - -C "$HOME/commit" . ;;
            esac
            SH);
    }

    /**
     * The words that start a call of Compose for a checkout.
     *
     * @return list<string>
     */
    private function composeCall(): array
    {
        return ['compose', '--project-directory', '.', '-f', '@ANY@', '-f', '@ANY@'];
    }
}
