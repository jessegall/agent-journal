<?php

declare(strict_types=1);

namespace App\States;

use App\Actors\Contracts\AgentTextRenderer;
use App\Agents\Contracts\HookInput;
use App\Bus\Contracts\Command;
use App\Drivers\Hooks\Enums\ReplyType;
use App\Drivers\Hooks\NativeHookObservation;
use App\States\Contracts\Events\Event;
use App\States\Contracts\ScriptedMomentRunner;
use App\States\Decisions\StateReplyDecision;
use App\States\Declarations\StateMethod;
use App\States\Exceptions\StateReplyRefused;
use App\States\Frames\Frame;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use App\Support\Storage\Data\WalkStep;

/**
 * A method selected on one live frame of the starting snapshot.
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
    private function hasScriptHook(\App\States\StateParticipant $state): bool
    {
        return $this->method->name === 'handleHook' && $state instanceof ScriptedMomentRunner;
    }

    /**
     * @param  \App\Bus\Contracts\Command<*>|\App\States\AgentState|\App\States\Contracts\Events\Event  $effect
     * @phpstan-assert-if-true \App\States\AgentState $effect
     */
    private function isStateEffect(
        \App\Bus\Contracts\Command|\App\States\AgentState|\App\States\Contracts\Events\Event $effect,
    ): bool
    {
        return $effect instanceof AgentState;
    }
}
