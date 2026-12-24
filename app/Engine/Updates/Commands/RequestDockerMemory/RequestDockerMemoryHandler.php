<?php

declare(strict_types=1);

namespace App\Engine\Updates\Commands\RequestDockerMemory;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Updates\DockerMemoryFolder;
use App\Engine\Updates\Events\UpdateChanged;
use Generator;

#[Handles(RequestDockerMemoryCommand::class)]
final readonly class RequestDockerMemoryHandler extends CommandHandler
{
    public function __construct(private DockerMemoryFolder $folder) {}

    /**
     * Requests the memory of the script that restarts Docker, and raises the change for every open page.
     */
    public function handle(): Generator
    {
        $this->folder->requestDockerMemory();

        yield new UpdateChanged();
    }
}
