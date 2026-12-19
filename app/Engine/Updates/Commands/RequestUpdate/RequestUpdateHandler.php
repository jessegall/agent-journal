<?php

declare(strict_types=1);

namespace App\Engine\Updates\Commands\RequestUpdate;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Updates\Contracts\UpdateFolder;
use App\Engine\Updates\Events\UpdateChanged;
use Carbon\CarbonImmutable;
use Generator;

#[Handles(RequestUpdateCommand::class)]
final readonly class RequestUpdateHandler extends CommandHandler
{
    public function __construct(private UpdateFolder $folder) {}

    /**
     * Writes the request for the updater and raises the change, which every open page that shows the update reads again.
     */
    public function handle(): Generator
    {
        $this->folder->requestUpdate(CarbonImmutable::now());

        yield new UpdateChanged();
    }
}
