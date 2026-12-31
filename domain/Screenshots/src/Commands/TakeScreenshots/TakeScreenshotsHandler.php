<?php

declare(strict_types=1);

namespace Domain\Screenshots\Commands\TakeScreenshots;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Screenshots\Jobs\TakeScreenshots;
use Generator;

#[Handles(TakeScreenshotsCommand::class)]
final readonly class TakeScreenshotsHandler extends CommandHandler
{
    /**
     * Puts the run on the queue.
     *
     * @param  TakeScreenshotsCommand  $command
     * @return Generator<mixed, TakeScreenshots, mixed, void>
     */
    public function handle(TakeScreenshotsCommand $command): Generator
    {
        yield new TakeScreenshots(
            $command->run,
            $command->names,
            $command->imageId,
            $command->actorId,
            $command->networkOf,
        );
    }
}
