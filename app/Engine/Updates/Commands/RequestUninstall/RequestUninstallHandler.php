<?php

declare(strict_types=1);

namespace App\Engine\Updates\Commands\RequestUninstall;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Updates\Contracts\UpdateFolder;
use App\Engine\Updates\Events\UpdateChanged;
use Carbon\CarbonImmutable;
use Generator;

#[Handles(RequestUninstallCommand::class)]
final readonly class RequestUninstallHandler extends CommandHandler
{
    public function __construct(private UpdateFolder $folder) {}

    /**
     * Writes the request for the updater and raises the change, so every open System page shows the journal going.
     */
    public function handle(RequestUninstallCommand $command): Generator
    {
        $this->folder->requestUninstall($command->removesDocker, CarbonImmutable::now());

        yield new UpdateChanged();
    }
}
