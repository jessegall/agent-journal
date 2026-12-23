<?php

declare(strict_types=1);

namespace App\Engine\Shell\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Settings\Events\SettingUpdated;
use App\Engine\Shell\Commands\FillProcessLine\FillProcessLineCommand;
use App\Engine\Shell\ProcessQueue;

/**
 * Starts waiting processes at once when the user lets more of them run side by side.
 */
final readonly class FillRaisedProcessLine
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Fills the line when the number of processes at once changed.
     */
    public function handle(SettingUpdated $updated): void
    {
        if ($updated->key === ProcessQueue::LIMIT) {
            $this->commands->dispatch(new FillProcessLineCommand());
        }
    }
}
