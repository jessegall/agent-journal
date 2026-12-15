<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\Commands\CloseDockItems\CloseDockItemsCommand;
use Domain\Chat\Data\CloseDockItemsData;
use Domain\Questions\Events\QuestionUpdated;
use Domain\Questions\Models\Question;
use Domain\Questions\QuestionsDomain;

/**
 * Closes the cards of a cancelled question, and leaves those of one that was reworded.
 */
#[RequiresOptionalDomain(QuestionsDomain::class)]
final readonly class CloseCancelledQuestion
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Closes every card of the question.
     */
    public function handle(QuestionUpdated $event): void
    {
        if (! $event->status->isEnded()) {
            return;
        }

        $record = RecordReference::to(Question::class, $event->questionId)->toText();

        $this->commands->dispatch(new CloseDockItemsCommand($record, CloseDockItemsData::now()));
    }
}
