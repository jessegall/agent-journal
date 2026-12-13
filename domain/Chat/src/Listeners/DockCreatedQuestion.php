<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\Commands\OfferDockItem\OfferDockItemCommand;
use Domain\Chat\Data\OfferDockItemData;
use Domain\Core\Agents\CurrentInbox;
use Domain\Questions\Events\QuestionCreated;
use Domain\Questions\Models\Question;
use Domain\Questions\QuestionsDomain;

/**
 * Docks a new question as a waiting card in its chat, beside its mark.
 */
#[RequiresOptionalDomain(QuestionsDomain::class)]
final readonly class DockCreatedQuestion
{
    public function __construct(private CommandBus $commands, private CurrentInbox $currentInbox) {}

    /**
     * Offers the question to the dock of its agent's chat; nothing for a question of no chat.
     */
    public function handle(QuestionCreated $created): void
    {
        $record = RecordReference::to(Question::class, $created->questionId)->toText();
        $data = OfferDockItemData::from(['record' => $record, 'isWaiting' => true]);

        foreach ($this->currentInbox->id() as $inboxId) {
            $this->commands->dispatch(new OfferDockItemCommand($inboxId, $data));
        }
    }
}
