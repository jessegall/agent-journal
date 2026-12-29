<?php

declare(strict_types=1);

namespace App\Engine\Updates\Commands\RestartDocker;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Updates\DockerMemoryFolder;
use App\Engine\Updates\Events\UpdateChanged;
use Generator;

#[Handles(RestartDockerCommand::class)]
final readonly class RestartDockerHandler extends CommandHandler
{
    public function __construct(private DockerMemoryFolder $folder) {}

    /**
     * Requests the restart of the script outside Docker, and raises the change for every open page.
     */
    public function handle(): Generator
    {
        $this->folder->requestDockerRestart();

        yield new UpdateChanged();
    }
}
