<?php

declare(strict_types=1);

namespace Domain\Questions\Listeners;

use App\Bus\Contracts\Events\Listener;
use App\Bus\Contracts\JournalCommandDispatcher;
use App\Bus\Enums\CommandEntry;
use App\Sessions\Events\SessionOpened;
use Domain\Questions\Commands\DeliverWaitingQuestionAnswers\DeliverWaitingQuestionAnswersCommand;

/**
 * A session that opens gets the notices of answers that came while its agent ran none, a page at a time.
 */
final readonly class DeliverWaitingQuestionAnswer implements Listener
{
    private const string TRUSTED_ENTRY = 'opened session';

    public function __construct(private JournalCommandDispatcher $journal) {}

    public function handle(SessionOpened $event): void
    {
        do {
            $delivered = $this->journal->runAsJournal(
                CommandEntry::EngineCleanup,
                self::TRUSTED_ENTRY,
                new DeliverWaitingQuestionAnswersCommand($event->agentId),
            )->get();
        } while ($delivered === DeliverWaitingQuestionAnswersCommand::BATCH);
    }
}
