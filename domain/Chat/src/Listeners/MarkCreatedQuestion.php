<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Questions\Events\QuestionCreated;
use Domain\Questions\Models\Question;
use Domain\Questions\QuestionsDomain;
use PhpOption\None;

/**
 * Puts a question an agent asked in the chat the agent works in, where it is drawn as a card to answer.
 */
#[RequiresOptionalDomain(QuestionsDomain::class)]
final readonly class MarkCreatedQuestion
{
    public function __construct(
        private CommandBus $commands,
        private InboxesApi $inboxes,
    ) {}

    /**
     * Creates the question's mark in the chat it was asked in; one asked outside a chat gets none.
     */
    public function handle(QuestionCreated $created): void
    {
        $inboxId = $created->runSubject->flatMap(InboxSubject::inboxIdOf(...));

        foreach ($inboxId->filter($this->inboxes->exists(...)) as $inboxId) {
            $record = RecordReference::to(Question::class, $created->questionId);
            $data = CreateChatMarkData::from(['type' => ChatMarkType::Record, 'subject' => $record->toText()]);

            $this->commands->dispatch(
                new CreateChatMarkCommand($inboxId, $data, None::create()),
            );
        }
    }
}
