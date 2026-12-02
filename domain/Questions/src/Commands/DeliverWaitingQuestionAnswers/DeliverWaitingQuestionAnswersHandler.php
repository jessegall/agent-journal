<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\DeliverWaitingQuestionAnswers;

use App\Agents\Models\Agent;
use App\Support\ActorReference;
use Domain\Questions\Commands\Support\QuestionCommandHandler;
use Domain\Questions\Models\QuestionAnswerNotice;
use Domain\Questions\Support\AnswerNoticeSender;

final readonly class DeliverWaitingQuestionAnswersHandler extends QuestionCommandHandler
{
    public function __construct(private AnswerNoticeSender $notices) {}

    public function handle(DeliverWaitingQuestionAnswersCommand $command): int
    {
        $waiting = QuestionAnswerNotice::query()
            ->undeliveredFor(ActorReference::ofClass(Agent::class, $command->agentId))
            ->lockForUpdate()
            ->limit(DeliverWaitingQuestionAnswersCommand::BATCH)
            ->get();

        foreach ($waiting as $notice) {
            $this->notices->deliver($notice);
        }

        return $waiting->count();
    }
}
