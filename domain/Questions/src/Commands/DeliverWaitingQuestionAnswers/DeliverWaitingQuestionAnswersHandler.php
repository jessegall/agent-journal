<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\DeliverWaitingQuestionAnswers;

use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Questions\Commands\Support\QuestionCommandHandler;
use Domain\Questions\Resolvers\QuestionAnswerNoticeResolver;
use Domain\Questions\Support\AnswerNoticeSender;

final readonly class DeliverWaitingQuestionAnswersHandler extends QuestionCommandHandler
{
    public function __construct(
        private AnswerNoticeSender $notices,
        #[Resolver(lock: true)]
        private QuestionAnswerNoticeResolver $questionAnswerNoticeResolver,
    ) {}

    public function handle(DeliverWaitingQuestionAnswersCommand $command): int
    {
        $recipient = ActorReference::ofClass(Agent::class, $command->agentId);
        $limit = DeliverWaitingQuestionAnswersCommand::BATCH;
        $waiting = $this->questionAnswerNoticeResolver->undeliveredFor($recipient, $limit)->many()->resolve();

        foreach ($waiting as $notice) {
            $this->notices->deliver($notice);
        }

        return $waiting->count();
    }
}
