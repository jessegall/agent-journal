<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\Commands\CloseDockItems\CloseDockItemsCommand;
use Domain\Chat\Data\CloseDockItemsData;
use Domain\Plans\Events\PlanUpdated;
use Domain\Plans\Models\Plan;
use Domain\Plans\PlansDomain;

/**
 * Closes the cards of a plan that ended, completed or cancelled, in every chat, also when pinned.
 */
#[RequiresOptionalDomain(PlansDomain::class)]
final readonly class ClosePlanDock
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Closes every card of the plan once it has ended; nothing for any other change.
     */
    public function handle(PlanUpdated $updated): void
    {
        if (! $updated->status->isEnded()) {
            return;
        }

        $record = RecordReference::to(Plan::class, $updated->planId)->toText();

        $this->commands->dispatch(new CloseDockItemsCommand($record, CloseDockItemsData::now()));
    }
}
