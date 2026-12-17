<?php

declare(strict_types=1);

namespace App\Engine\Updates\Commands\NotifyUpdateChange;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Updates\Events\UpdateChanged;
use Generator;

#[Handles(NotifyUpdateChangeCommand::class)]
final readonly class NotifyUpdateChangeHandler extends CommandHandler
{
    /**
     * Raises the change, which every open page that shows the update reads again.
     */
    public function handle(): Generator
    {
        yield new UpdateChanged();
    }
}
