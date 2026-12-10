<?php

declare(strict_types=1);

namespace Domain\Questions\Listeners;

use App\Bus\Contracts\Events\Listener;
use App\Bus\Contracts\JournalCommandDispatcher;
use App\Sessions\Events\SessionOpened;
use Domain\Questions\Commands\DeliverWaitingQuestionAnswers\DeliverWaitingQuestionAnswersCommand;

/**
 * A session that opens gets the notices of answers that came while its agent ran none, a page at a time.
 *
 * @deprecated
 */
final readonly class DeliverWaitingQuestionAnswer implements Listener
{
    public function __construct(private JournalCommandDispatcher $journal) {}

    public function handle(SessionOpened $event): void
    {
        do {
            $delivered = $this->journal->run('deliver waiting question answers', new DeliverWaitingQuestionAnswersCommand($event->agentId))->get();
        } while ($delivered === DeliverWaitingQuestionAnswersCommand::BATCH);
    }
}
