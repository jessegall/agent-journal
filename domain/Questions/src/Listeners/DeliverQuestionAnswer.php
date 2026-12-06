<?php

declare(strict_types=1);

namespace Domain\Questions\Listeners;

use App\Actors\Enums\ActorAbility;
use App\Bus\Contracts\Events\Listener;
use App\Bus\Contracts\JournalCommandDispatcher;
use App\Bus\Enums\CommandEntry;
use Domain\Questions\Commands\DeliverWaitingQuestionAnswers\DeliverWaitingQuestionAnswersCommand;
use Domain\Questions\Events\QuestionAnswered;
use Domain\Questions\Models\Question;
use Domain\Questions\Resolvers\QuestionResolver;

/**
 * Once an answer to an agent's question is committed, its notice goes to the agent's running session at once; an
 * agent with none running gets it at its next session start.
 */
final readonly class DeliverQuestionAnswer implements Listener
{
    private const string TRUSTED_ENTRY = 'answered question';

    public function __construct(private JournalCommandDispatcher $journal) {}

    public function handle(QuestionAnswered $event): void
    {
        $sender = QuestionResolver::oneById($event->questionId)->resolve()->sender;

        if (ActorAbility::WorksInSessions->isHeldBy($sender)) {
            $this->journal->runAsJournal(
                CommandEntry::EngineCleanup,
                self::TRUSTED_ENTRY,
                new DeliverWaitingQuestionAnswersCommand($sender->id),
            );
        }
    }
}
