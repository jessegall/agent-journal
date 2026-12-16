<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

/**
 * Puts a Git that cannot read a log first on a script's path, for a history Git cannot read.
 */
trait BreaksGitLog
{
    /**
     * The environment of a Git first on the path that cannot read a log, and the real Git it runs for everything else.
     *
     * @param  string  $root
     * @return array<string, string>
     */
    private static function gitWithoutLog(string $root): array
    {
        $realGit = trim(Process::run(['sh', '-c', 'command -v git'])->throw()->output());

        File::ensureDirectoryExists("{$root}/bin");
        File::copy(base_path('domain/Projects/tests/Support/scripts/git-without-log.sh'), "{$root}/bin/git");
        File::chmod("{$root}/bin/git", 0755);

        return [
            'PATH' => "{$root}/bin:".getenv('PATH'),
            'REAL_GIT' => $realGit,
        ];
    }
}
