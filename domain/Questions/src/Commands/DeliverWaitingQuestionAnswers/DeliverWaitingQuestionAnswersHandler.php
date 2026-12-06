<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\DeliverWaitingQuestionAnswers;

use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Scopes\EntryValue;
use Domain\Questions\Commands\Support\QuestionCommandHandler;
use Domain\Questions\Models\QuestionAnswerNotice;
use Domain\Questions\Resolvers\QuestionAnswerNoticeResolver;
use Domain\Questions\Resolvers\Scopes\WaitingAnswerNoticeScope;
use Domain\Questions\Support\AnswerNoticeSender;

final readonly class DeliverWaitingQuestionAnswersHandler extends QuestionCommandHandler
{
    /**
     * @param  QuestionAnswerNoticeResolver<mixed> & CollectionResolver<QuestionAnswerNotice>  $waitingNotices
     */
    public function __construct(
        private AnswerNoticeSender $notices,
        #[Locked]
        #[Scoped([new WaitingAnswerNoticeScope(new EntryValue('command.recipient'))])]
        private QuestionAnswerNoticeResolver&CollectionResolver $waitingNotices,
    ) {}

    public function handle(DeliverWaitingQuestionAnswersCommand $command): int
    {
        $waiting = $this->waitingNotices->resolve();

        foreach ($waiting as $notice) {
            $this->notices->deliver($notice);
        }

        return $waiting->count();
    }
}
