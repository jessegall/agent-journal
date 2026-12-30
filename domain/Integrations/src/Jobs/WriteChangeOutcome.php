<?php

declare(strict_types=1);

namespace Domain\Integrations\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Dto\RecordNotice;
use Domain\Integrations\Models\IntegrationChange;
use Domain\Integrations\Support\OutcomeWriter;

/**
 * Writes what came of a change in the chat of the agent that prepared it, so it goes on with it.
 */
final readonly class WriteChangeOutcome implements Job
{
    public function __construct(public string $changeId) {}

    /**
     * Writes the outcome as the owner of the integration; nothing for a change prepared outside a chat.
     */
    public function handle(OutcomeWriter $outcomes): void
    {
        foreach (IntegrationChange::findById($this->changeId) as $change) {
            $record = RecordReference::to(IntegrationChange::class, $change->id);

            $line = self::textOf($change);

            $notice = new RecordNotice($change->actor_id, $record, $line);

            foreach ($change->inbox_id as $inboxId) {
                $outcomes->write($inboxId, $change->getAccount()->owner_actor_id, $notice);
            }
        }
    }

    /**
     * What the agent reads: how the change ended, with the reason when the owner gave one.
     */
    private static function textOf(IntegrationChange $change): string
    {
        $text = __("integrations.change_message.{$change->currentStatus()->value}", ['title' => $change->title]);

        foreach ($change->reason as $reason) {
            return __('integrations.change_message.with_reason', [
                'message' => $text,
                'reason' => $reason,
            ]);
        }

        return $text;
    }
}
