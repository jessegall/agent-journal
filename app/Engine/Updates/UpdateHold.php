<?php

declare(strict_types=1);

namespace App\Engine\Updates;

use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;

/**
 * Whether this app container handed the requests an update holds on to the app that replaces it: the updater hands
 * them over just before it stops the container, which keeps the mark until it goes.
 */
final readonly class UpdateHold
{
    public function __construct(
        private Filesystem $files,
        #[Config('journal.updates.hand_over_file')]
        private string $handOverFile,
    ) {}

    /**
     * Marks this container's held requests as handed over to the app that replaces it.
     */
    public function handOver(): void
    {
        $this->files->put($this->handOverFile, implode([]));
    }

    /**
     * Whether this container handed its held requests over.
     */
    public function isHandedOver(): bool
    {
        return $this->files->exists($this->handOverFile);
    }
}
