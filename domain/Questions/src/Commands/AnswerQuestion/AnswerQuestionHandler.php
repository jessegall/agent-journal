<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\AnswerQuestion;

use App\Bus\Attributes\Atomic;
use App\Messages\Exceptions\InboxUnavailable;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Time\Contracts\ServerClock;
use Domain\Questions\Commands\RecordQuestionAnswerNotice\RecordQuestionAnswerNoticeCommand;
use Domain\Questions\Commands\Support\QuestionCommandHandler;
use Domain\Questions\Contracts\QuestionTargetHandler;
use Domain\Questions\Exceptions\QuestionRefused;
use Domain\Questions\Models\Question;
use Domain\Questions\Resolvers\QuestionResolver;
use Generator;

/**
 * Only the target, still attached to the inbox, answers, and only once; the question's row is locked while it does, and
 * the asking agent's notice and work are written in the same transaction.
 */
#[Atomic]
final readonly class AnswerQuestionHandler extends QuestionCommandHandler implements QuestionTargetHandler
{
    /**
     * @param  QuestionResolver<Question>  $question
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private QuestionResolver $question,

        // ----------[ Dependencies ]----------

        private ServerClock $clock,

    ) {}

    /**
     * @return Generator<int, RecordQuestionAnswerNoticeCommand, null, null>
     *
     * @throws InboxUnavailable
     * @throws QuestionRefused
     */
    public function handle(AnswerQuestionCommand $command): Generator
    {
        $answeredBy = $command->actor();
        $question = $this->question->resolve();

        if (! InboxResolver::one($question->inbox_id)->resolve()->hasActiveMember($answeredBy)) {
            throw InboxUnavailable::forActor($question->inbox_id);
        }

        $question->answer($answeredBy, trim($command->answer), $this->clock->now());

        yield new RecordQuestionAnswerNoticeCommand($question->id);

        return null;
    }
}
