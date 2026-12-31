<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\UndoExampleAutomations;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Automation\Data\UndoneAutomationsData;
use Domain\Automation\Models\Automation;
use Domain\Automation\Support\RunWaiterReader;

#[Handles(UndoExampleAutomationsCommand::class)]
final readonly class UndoExampleAutomationsHandler extends CommandHandler
{
    public function __construct(private RunWaiterReader $waiters) {}

    /**
     * What was deleted, and what stays.
     */
    public function handle(UndoExampleAutomationsCommand $command): UndoneAutomationsData
    {
        $deletedCount = 0;
        $keptTitles = [];

        foreach (Automation::query()->whereKey($command->data->automationIds)->oldest('number')->get() as $automation) {
            if ($automation->version !== $command->data->version) {
                $keptTitles[] = $automation->title;

                continue;
            }

            $automation->remove($this->waiters);

            $deletedCount++;
        }

        return new UndoneAutomationsData($deletedCount, $keptTitles);
    }
}
