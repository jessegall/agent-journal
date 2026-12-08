<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\DeliverWaitingQuestionAnswers;

use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;
use Domain\Questions\QuestionCommand;

/**
 * Delivers to the agent's running session the notices of answers it has not had yet, oldest first, a bounded page at
 * a time; returns how many it took up.
 *
 * @extends QuestionCommand<int>
 */
#[HandledBy(DeliverWaitingQuestionAnswersHandler::class)]
#[CommandEntryAttribute(CommandEntry::EngineCleanup, 'deliver waiting question answers')]
final readonly class DeliverWaitingQuestionAnswersCommand extends QuestionCommand
{
    public const int BATCH = 50;

    public function __construct(public string $agentId) {}

    /**
     * The agent the waiting answers are for.
     */
    public function recipient(): ActorReference
    {
        return ActorReference::ofClass(Agent::class, $this->agentId);
    }
}
