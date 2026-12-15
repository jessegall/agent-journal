<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\Commands\CloseDockItems\CloseDockItemsCommand;
use Domain\Chat\Data\CloseDockItemsData;
use Domain\Questions\Events\QuestionAnswered;
use Domain\Questions\Models\Question;
use Domain\Questions\QuestionsDomain;

/**
 * Closes the cards of an answered question in every chat.
 */
#[RequiresOptionalDomain(QuestionsDomain::class)]
final readonly class CloseAnsweredQuestion
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Closes every card of the question.
     */
    public function handle(QuestionAnswered $event): void
    {
        $record = RecordReference::to(Question::class, $event->questionId)->toText();

        $this->commands->dispatch(new CloseDockItemsCommand($record, CloseDockItemsData::now()));
    }
}
