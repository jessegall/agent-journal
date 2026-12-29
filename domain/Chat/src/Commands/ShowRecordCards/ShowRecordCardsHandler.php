<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\ShowRecordCards;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\RecordReference;
use Domain\Chat\Entries\ChatEntryPager;
use Domain\Chat\Jobs\ShowChatStep;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Support\ChatInboxReader;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Generator;

/**
 * Shows the cards of a record anew that stand above the newest entries, which an open page reads by itself.
 */
#[Handles(ShowRecordCardsCommand::class)]
final readonly class ShowRecordCardsHandler extends CommandHandler
{
    public function __construct(private ChatInboxReader $inboxes, private ChatEntryPager $pager) {}

    /**
     * Sends the line of each mark that shows the record as a card further up in its chat.
     */
    public function handle(ShowRecordCardsCommand $command): Generator
    {
        $record = RecordReference::fromText($command->record);

        foreach (ChatMark::query()->forRecord($record)->get() as $mark) {
            if ($this->standsFurtherUp($mark)) {
                yield new ShowChatStep($mark->inbox_id, $mark->id, $mark->actor_id);
            }
        }
    }

    /**
     * Whether the mark is in a chat that is there, above its newest entries.
     */
    private function standsFurtherUp(ChatMark $mark): bool
    {
        return $this->inboxes->findById($mark->inbox_id)
            ->filterNot(fn (InboxContract $inbox): bool => in_array(
                $mark->id,
                $this->pager->newest($inbox)->recordIds(),
                true,
            ))
            ->isDefined();
    }
}
