<?php

declare(strict_types=1);

namespace App\Engine\Updates\Commands\CancelDockerMemory;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Updates\DockerMemoryFolder;
use App\Engine\Updates\Events\UpdateChanged;
use Generator;

#[Handles(CancelDockerMemoryCommand::class)]
final readonly class CancelDockerMemoryHandler extends CommandHandler
{
    public function __construct(private DockerMemoryFolder $folder) {}

    /**
     * Withdraws the request, and raises the change for every open page.
     */
    public function handle(): Generator
    {
        $this->folder->cancel();

        yield new UpdateChanged();
    }
}
