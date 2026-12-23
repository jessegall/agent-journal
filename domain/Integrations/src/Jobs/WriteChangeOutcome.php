<?php

declare(strict_types=1);

namespace Domain\Integrations\Jobs;

use App\Engine\Actors\CurrentActor;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Integrations\Models\IntegrationChange;

/**
 * Writes what came of a change in the chat of the agent that prepared it, so it goes on with it.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class WriteChangeOutcome implements Job
{
    public function __construct(public string $changeId) {}

    /**
     * Writes the outcome as the owner of the integration; nothing for a change prepared outside a chat, or in a chat the
     * owner is not in.
     */
    public function handle(ChatApi $chat, InboxesApi $inboxes, CurrentActor $current): void
    {
        foreach (IntegrationChange::findById($this->changeId) as $change) {
            foreach ($change->inbox_id as $inboxId) {
                $filters = InboxFilters::all()->withMembers()->only($inboxId);
                $inbox = $inboxes->findMany($filters)->get($inboxId);

                if ($inbox === null) {
                    continue;
                }

                $ownerId = $change->getAccount()->owner_actor_id;

                if (! in_array($ownerId, $inbox->memberActorIds(), true)) {
                    continue;
                }

                $body = __("integrations.change_message.{$change->currentStatus()->value}", [
                    'title' => $change->title,
                ]);

                $record = RecordReference::to(IntegrationChange::class, $change->id);

                $current->actingAs($ownerId, static fn () => $chat->writeReply($inboxId, $record, $body));
            }
        }
    }
}
