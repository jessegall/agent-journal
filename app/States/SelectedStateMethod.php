<?php

declare(strict_types=1);

namespace App\States;

use App\Actors\Contracts\AgentTexts;
use App\Drivers\Hooks\Enums\AnswerType;
use App\States\Contracts\Events\Event;
use App\States\Decisions\Decision;
use App\States\Declarations\StateMethod;
use App\States\Frames\Frame;
use App\Support\Storage\WalkStep;

/**
 * A method selected on one live frame of the starting snapshot.
 */
final readonly class SelectedStateMethod
{
    public function __construct(
        public Frame $frame,
        public StateMethod $method,
    ) {}

    public function answerEvent(Event $event): mixed
    {
        return $this->frame->answerEvent($event, $this->method->name);
    }

    /**
     * The step of a walk this selection took: the frame and method it chose, how the state answered and how many
     * lines it added.
     */
    public function walkStep(Decision $decision, int $lineCount, AgentTexts $texts): WalkStep
    {
        $stateType = $this->frame->typeKey();
        $answer = $decision->answerType();

        $denialReason = $this->denialReason($decision, $texts);

        return new WalkStep(
            frameId: $this->frame->id,
            stateType: $stateType,
            hookMethod: $this->method->name,
            answer: $answer,
            contextCount: $lineCount,
            denialReason: $denialReason,
        );
    }

    private function denialReason(Decision $decision, AgentTexts $texts): string|null
    {
        if ($decision->answerType() !== AnswerType::Deny) {
            return null;
        }

        return $texts->render($decision->refusalReason());
    }
}
