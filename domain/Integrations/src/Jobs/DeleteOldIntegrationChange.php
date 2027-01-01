<?php

declare(strict_types=1);

namespace Domain\Integrations\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\Integrations\Commands\DeleteOutdatedIntegrationChange\DeleteOutdatedIntegrationChangeCommand;
use Domain\Integrations\Models\IntegrationChange;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;

/**
 * Deletes the changes that ended more than a day ago, with everything they hold.
 */
#[RunEvery(30)]
#[Queue('long'), Connection('long')]
final class DeleteOldIntegrationChange implements BusMessage, ShouldQueue
{
    /**
     * The most changes deleted in one round; the rest follows the next round.
     */
    private const int ROUND_LIMIT = 200;

    /**
     * Deletes one round of outdated changes, the oldest first.
     */
    public function handle(CommandBus $commands): void
    {
        $ids = IntegrationChange::query()->outdated()->oldest('id')->limit(self::ROUND_LIMIT)->pluck('id');

        foreach ($ids as $changeId) {
            $commands->dispatch(new DeleteOutdatedIntegrationChangeCommand($changeId));
        }
    }
}
