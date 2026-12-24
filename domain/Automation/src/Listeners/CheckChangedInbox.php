<?php

declare(strict_types=1);

namespace Domain\Automation\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Records\RecordReference;
use Domain\Automation\Commands\CheckAutomationReach\CheckAutomationReachCommand;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Models\Automation;
use Domain\Core\Inboxes\Events\InboxDeleted;
use Domain\Core\Inboxes\Events\InboxMemberRemoved;
use Domain\Core\Inboxes\Events\InboxMemberUpdated;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Rechecks automations that depend on an inbox when access may have been lost.
 */
final readonly class CheckChangedInbox
{
    public function __construct(private CommandBus $bus) {}

    /**
     * Stops affected automations with reach outside their home, or set from another chat.
     */
    public function handle(InboxDeleted|InboxMemberRemoved|InboxMemberUpdated $event): void
    {
        $place = RecordReference::to(Inbox::class, $event->inboxId)->toText();

        $affected = Automation::query()->whereIn('status', [AutomationStatus::On, AutomationStatus::Off])
            ->where(static fn (Builder $query) => $query->where('destination', $place)->orWhere('said_place', $place)
                ->orWhere(static fn (Builder $home) => $home->where('place', $place)->where(
                    static fn (Builder $reach) => $reach->whereNotNull('destination')->orWhereNotNull('said_place')
                        ->orWhereNotNull('set_from'),
                )));

        foreach ($affected->lazyById(100) as $automation) {
            try {
                $this->bus->dispatch(new CheckAutomationReachCommand($automation->id));
            } catch (ModelNotFoundException) {
                // The automation was deleted after it was selected.
            }
        }
    }
}
