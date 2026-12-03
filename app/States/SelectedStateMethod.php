<?php

declare(strict_types=1);

namespace App\States;

use App\Actors\Contracts\AgentTextRenderer;
use App\Agents\Contracts\HookInput;
use App\Drivers\Hooks\Dtos\NativeHookObservation;
use App\Drivers\Hooks\Enums\ReplyType;
use App\Scripts\Contracts\ScriptedMoments;
use App\States\Contracts\Events\Event;
use App\States\Decisions\Decision;
use App\States\Declarations\StateMethod;
use App\States\Frames\Frame;
use App\Support\Storage\Data\WalkStep;

/**
 * A method selected on one live frame of the starting snapshot.
 */
final readonly class SelectedStateMethod
{
    public function __construct(
        public Frame $frame,
        public StateMethod $method,
    ) {}

    public function replyHook(HookInput $input, NativeHookObservation|null $observation): mixed
    {
        $state = $this->frame->state;

        if ($state instanceof ScriptedMoments) {
            return $state->handleHook($input, $observation);
        }

        return $this->frame->reply($input);
    }

    public function replyEvent(Event $event): mixed
    {
        return $this->frame->replyEvent($event, $this->method->name);
    }

    /**
     * The step of a walk this selection took: the frame and method it chose, how the state answered and how many
     * lines it added.
     */
    public function walkStep(Decision $decision, int $lineCount, AgentTextRenderer $texts): WalkStep
    {
        $stateType = $this->frame->typeKey();
        $reply = $decision->replyType();

        $denialReason = $this->denialReason($decision, $texts);

        return new WalkStep(
            frameId: $this->frame->id,
            stateType: $stateType,
            hookMethod: $this->method->name,
            reply: $reply,
            contextCount: $lineCount,
            denialReason: $denialReason,
        );
    }

    private function denialReason(Decision $decision, AgentTextRenderer $texts): string|null
    {
        if ($decision->replyType() !== ReplyType::Deny) {
            return null;
        }

        return $texts->render($decision->refusalReason());
    }
}
