<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\RecordProgramImage;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Models\ProgramImage;

#[Handles(RecordProgramImageCommand::class)]
final readonly class RecordProgramImageHandler extends CommandHandler
{
    /**
     * Records the change on the image of its tag, beside the image published for its key, both locked first.
     */
    public function handle(RecordProgramImageCommand $command): ProgramImage
    {
        $change = $command->change;
        $current = ProgramImage::query()->withTag($change->tag)->lockForUpdate()->option();
        $winner = ProgramImage::query()->winnerFor($change)->lockForUpdate()->option();

        return ProgramImage::record($current, $winner, $change);
    }
}
