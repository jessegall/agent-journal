<?php

declare(strict_types=1);

namespace Domain\Integrations\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\Integrations\Commands\FinishIntegrationChange\FinishIntegrationChangeCommand;
use Domain\Integrations\Data\FinishIntegrationChangeData;
use Domain\Integrations\Models\IntegrationChange;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Ends each allowed change nobody knows the outcome of any more, such as one whose worker was lost, so its agent is told.
 */
#[RunEvery(1)]
final class FinishLostIntegrationChange implements BusMessage, ShouldQueue
{
    /**
     * The most changes ended in one round; the rest follows the next round.
     */
    private const int ROUND_LIMIT = 50;

    /**
     * Ends one round of them as unknown, the oldest first. None of them is sent after this.
     */
    public function handle(CommandBus $commands): void
    {
        $changeIds = IntegrationChange::query()->sendingTooLong()->oldest('id')->limit(self::ROUND_LIMIT)->pluck('id');

        foreach ($changeIds as $changeId) {
            $commands->dispatch(new FinishIntegrationChangeCommand($changeId, FinishIntegrationChangeData::ofLost()));
        }
    }
}
