<?php

declare(strict_types=1);

namespace App\Engine\Shell\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Settings\Events\SettingUpdated;
use App\Engine\Shell\Commands\FillProcessLine\FillProcessLineCommand;
use App\Engine\Shell\ProcessQueue;

/**
 * Starts waiting processes at once when the user lets more of them run side by side, or no longer has them wait for
 * memory or the processor.
 */
final readonly class FillRaisedProcessLine
{
    /**
     * The settings that say how many processes run at once.
     */
    private const array HOLDING = [
        ProcessQueue::LIMIT,
        ProcessQueue::SHORT_LIMIT,
        ProcessQueue::WAITS_FOR_MEMORY,
        ProcessQueue::WAITS_FOR_PROCESSOR,
    ];

    public function __construct(private CommandBus $commands) {}

    /**
     * Fills the line when one of the settings that hold it changed.
     */
    public function handle(SettingUpdated $updated): void
    {
        if (in_array($updated->key, self::HOLDING, true)) {
            $this->commands->dispatch(new FillProcessLineCommand());
        }
    }
}
