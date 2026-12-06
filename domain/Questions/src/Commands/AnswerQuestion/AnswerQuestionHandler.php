<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\AnswerQuestion;

use App\Bus\Attributes\AtomicChildren;
use App\Messages\Exceptions\InboxUnavailable;
use App\Resolvers\Inboxes\InboxMemberResolver;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use App\Support\Time\Contracts\ServerClock;
use Domain\Questions\Commands\RecordQuestionAnswerNotice\RecordQuestionAnswerNoticeCommand;
use Domain\Questions\Commands\Support\QuestionCommandHandler;
use Domain\Questions\Exceptions\QuestionRefused;
use Domain\Questions\Models\Question;
use Domain\Questions\Resolvers\QuestionResolver;
use Generator;

/**
 * Only the target, still attached to the inbox, answers, and only once; the question's row is locked while it does, and
 * the asking agent's notice and work are written in the same transaction.
 */
// ----------[ Resolver Scopes ]----------

#[Scoped(Question::class, [
    new IdScope(new EntryValue('command.questionId')),
])]

// ----------[ Attributes ]----------

#[AtomicChildren('The notice and work of the asker must agree with the answer.')]
final readonly class AnswerQuestionHandler extends QuestionCommandHandler
{
    /**
     * @param  QuestionResolver<Question>  $question
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE), Locked]
        private QuestionResolver $question,

        // ----------[ Dependencies ]----------

        private ServerClock $clock,
        #[Resolver]
        private InboxMemberResolver $inboxMemberResolver,

    ) {}

    /**
     * @return Generator<int, RecordQuestionAnswerNoticeCommand, null, null>
     *
     * @throws InboxUnavailable
     * @throws QuestionRefused
     */
    public function handle(AnswerQuestionCommand $command): Generator
    {
        $answeredBy = $command->dispatchedBy();
        $question = $this->question->resolve();

        if (! $this->inboxMemberResolver->isAttached($question->inbox_id, $answeredBy)->resolve()) {
            throw InboxUnavailable::forActor($question->inbox_id);
        }

        $question->answer($answeredBy, trim($command->answer), $this->clock->now());

        yield new RecordQuestionAnswerNoticeCommand($question->id);

        return null;
    }
}
