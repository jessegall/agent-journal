<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\RecordDriverImage;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Models\DriverImage;

#[Handles(RecordDriverImageCommand::class)]
final readonly class RecordDriverImageHandler extends CommandHandler
{
    /**
     * Records the change on the image of its tag, beside the image published for its key, both locked first.
     */
    public function handle(RecordDriverImageCommand $command): DriverImage
    {
        $change = $command->change;

        return DriverImage::record($change);
    }
}
