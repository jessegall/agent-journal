<?php

declare(strict_types=1);

namespace App\Engine\Updates\Commands\RequestFactoryReset;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Updates\Contracts\UpdateFolder;
use Carbon\CarbonImmutable;

#[Handles(RequestFactoryResetCommand::class)]
final readonly class RequestFactoryResetHandler extends CommandHandler
{
    public function __construct(private UpdateFolder $folder) {}

    /**
     * Writes the request for the updater.
     */
    public function handle(): void
    {
        $this->folder->requestFactoryReset(CarbonImmutable::now());
    }
}
