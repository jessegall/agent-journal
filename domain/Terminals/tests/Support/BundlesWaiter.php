<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Support;

use Illuminate\Support\Facades\File;

/**
 * Lays out the terminal waiter as the bundle holds it, beside the wake file of a program, for a script test.
 */
trait BundlesWaiter
{
    /**
     * The path of the waiter in a bundle folder inside the folder, with the process runner and the program's wake file beside it.
     */
    private function waiterIn(string $folder, string $program): string
    {
        $bundle = "{$folder}/bundle";

        File::ensureDirectoryExists("{$bundle}/lib/wake");

        File::copy(base_path('domain/Terminals/resources/terminal/wait-for-work.sh'), "{$bundle}/wait-for-work.sh");
        File::copy(base_path('domain/Terminals/resources/terminal/run-process.sh'), "{$bundle}/run-process.sh");
        File::copy(base_path("resources/terminal-programs/{$program}/lib/wake/{$program}.sh"), "{$bundle}/lib/wake/{$program}.sh");

        return "{$bundle}/wait-for-work.sh";
    }
}
