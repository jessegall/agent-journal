<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\AnswerQuestion;

use App\Bus\Attributes\AtomicChildren;
use App\Inboxes\Models\InboxMember;
use App\Messages\Exceptions\InboxUnavailable;
use App\Support\Time\Contracts\ServerClock;
use Domain\Questions\Commands\AttachQuestionAnswerWork\AttachQuestionAnswerWorkCommand;
use Domain\Questions\Commands\RecordQuestionAnswerNotice\RecordQuestionAnswerNoticeCommand;
use Domain\Questions\Commands\Support\QuestionCommandHandler;
use Domain\Questions\Exceptions\QuestionRefused;
use Domain\Questions\Models\Question;
use Generator;

/**
 * Only the target, still attached to the inbox, answers, and only once; the question's row is locked while it does, and
 * the asking agent's notice and work are written in the same transaction.
 */
#[AtomicChildren('The notice and work of the asker must agree with the answer.')]
final readonly class AnswerQuestionHandler extends QuestionCommandHandler
{
    public function __construct(private ServerClock $clock) {}

    /**
     * @return Generator<int, RecordQuestionAnswerNoticeCommand|AttachQuestionAnswerWorkCommand, null, null>
     *
     * @throws InboxUnavailable
     * @throws QuestionRefused
     */
    public function handle(AnswerQuestionCommand $command): Generator
    {
        $answeredBy = $command->dispatchedBy();
        $question = Question::findLockedById($command->questionId);

        if (! InboxMember::isAttached($question->inbox_id, $answeredBy)) {
            throw InboxUnavailable::forActor($question->inbox_id);
        }

        $question->answer($answeredBy, trim($command->answer), $this->clock->now());

        yield new RecordQuestionAnswerNoticeCommand($question->id);

        yield new AttachQuestionAnswerWorkCommand($question->id);

        return null;
    }
}
