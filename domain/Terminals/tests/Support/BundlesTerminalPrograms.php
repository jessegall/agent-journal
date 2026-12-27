<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Support;

use Illuminate\Support\Facades\File;

/**
 * Includes Terminals' program names in a test bundle.
 */
trait BundlesTerminalPrograms
{
    /**
     * Adds the names used to recognise running chats and their programs.
     */
    private function bundleTerminalPrograms(string $bundle): void
    {
        $folder = 'domain/Terminals/resources/terminal/lib/programs';

        File::copyDirectory(base_path($folder), "{$bundle}/lib/programs");
    }
}
