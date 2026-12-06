<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\DeliverWaitingQuestionAnswers;

use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use Domain\Questions\Commands\Support\QuestionCommandHandler;
use Domain\Questions\Models\QuestionAnswerNotice;
use Domain\Questions\Resolvers\QuestionAnswerNoticeResolver;
use Domain\Questions\Resolvers\Scopes\WaitingAnswerNoticeScope;
use Domain\Questions\Support\AnswerNoticeSender;
use Illuminate\Support\Collection;

#[Scoped(QuestionAnswerNotice::class, [new WaitingAnswerNoticeScope(new EntryValue('command.recipient'))])]
final readonly class DeliverWaitingQuestionAnswersHandler extends QuestionCommandHandler
{
    /**
     * @param  QuestionAnswerNoticeResolver<Collection<int, QuestionAnswerNotice>>  $waitingNotices
     */
    public function __construct(
        private AnswerNoticeSender $notices,
        #[Locked]
        #[ResolvesAs(ModelResolver::COLLECTION)]
        private QuestionAnswerNoticeResolver $waitingNotices,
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
