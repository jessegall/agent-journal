<?php

declare(strict_types=1);

namespace App\Deprecated\States;

use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Agents\Contracts\HookInput;
use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Drivers\Hooks\Enums\ReplyType;
use App\Deprecated\Drivers\Hooks\NativeHookObservation;
use App\Deprecated\States\Contracts\Events\Event;
use App\Deprecated\States\Contracts\ScriptedMomentRunner;
use App\Deprecated\States\Decisions\StateReplyDecision;
use App\Deprecated\States\Declarations\StateMethod;
use App\Deprecated\States\Exceptions\StateReplyRefused;
use App\Deprecated\States\Frames\Frame;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use App\Deprecated\Support\Storage\Data\WalkStep;
use App\Deprecated\States\StateParticipant;
use App\Deprecated\States\KeptReplyOrigin;
use App\Deprecated\States\AgentState;

/**
 * A method selected on one live frame of the starting snapshot.
 *
 * @deprecated
 */
final readonly class SelectedStateMethod
{
    public function __construct(
        public Frame $frame,
        public StateMethod $method,
        public StateParticipant $receiver,
        public int $slot,
    ) {}

    public function replyHook(HookInput $input, NativeHookObservation|null $observation = null): mixed
    {
        $state = $this->receiver;

        if ($this->hasScriptHook($state)) {
            return $state->handleHook($input, $observation);
        }

        return $input->replyBy($state);
    }

    /**
     * The method's reply to the event, given after it the resolvers it takes, built for this event.
     */
    public function replyEvent(Event $event): mixed
    {
        $context = ResolverContext::of(['event' => $event]);
        $readers = ResolverFactory::readersAfterFirst($this->receiver::class, $this->method->name, $context);

        return $this->receiver->{$this->method->name}($event, ...$readers);
    }

    public function replyMoment(): mixed
    {
        return $this->receiver->{$this->method->name}();
    }

    /**
     * @return list<Command<mixed>|Event>
     */
    public function momentEffects(): array
    {
        $reply = $this->replyMoment();
        $method = $this->method->name;
        $kept = KeptReplyOrigin::replying($reply, $this->receiver, $method, PHP_INT_MAX);

        return $this->verifiedEffects($kept);
    }

    /**
     * The step of a walk this selection took: the frame and method it chose, how the state answered and how many
     * lines it added.
     */
    public function walkStep(StateReplyDecision $decision, int $lineCount, AgentTextRenderer $texts): WalkStep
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

    private function denialReason(StateReplyDecision $decision, AgentTextRenderer $texts): string|null
    {
        if ($decision->replyType() !== ReplyType::Deny) {
            return null;
        }

        return $texts->render($decision->refusalReason());
    }

    /** @return list<Command<mixed>|Event> */
    private function verifiedEffects(KeptReplyOrigin $kept): array
    {
        $effects = [];

        foreach ($kept->effects() as $effect) {
            if ($this->isStateEffect($effect)) {
                throw StateReplyRefused::notAnEffect($kept->method(), $effect);
            }

            $effects[] = $effect;
        }

        return $effects;
    }

    /** @phpstan-assert-if-true =\App\States\Contracts\ScriptedMomentRunner $state */
    private function hasScriptHook(StateParticipant $state): bool
    {
        return $this->method->name === 'handleHook' && $state instanceof ScriptedMomentRunner;
    }

    /**
     * @param  \App\Bus\Contracts\Command<*>|\App\States\AgentState|\App\States\Contracts\Events\Event  $effect
     *
     * @phpstan-assert-if-true AgentState $effect
     */
    private function isStateEffect(
        Command|AgentState|Event $effect,
    ): bool {
        return $effect instanceof AgentState;
    }
}
