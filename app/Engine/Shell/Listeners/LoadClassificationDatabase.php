<?php

declare(strict_types=1);

namespace App\Engine\Shell\Listeners;

use App\Engine\Shell\Classifying\ShapeClassificationLoader;
use Laravel\Octane\Events\WorkerStarting;

/**
 * Loads the shell's classification database when an Octane worker starts, so it holds the files of this release.
 */
final readonly class LoadClassificationDatabase
{
    public function __construct(private ShapeClassificationLoader $loader) {}

    /**
     * Loads the classification database unless it already holds the shipped files.
     */
    public function handle(WorkerStarting $event): void
    {
        $this->loader->load();
    }
}
