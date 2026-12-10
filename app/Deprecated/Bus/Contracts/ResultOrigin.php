<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Contracts;

use App\Deprecated\Bus\Exceptions\HandlerResultRefused;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\Contracts\Events\Event;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\Decisions\ContextLine;
use App\Deprecated\States\Decisions\MessageLine;
use App\Deprecated\States\Decisions\StateReplyDecision;
use Closure;
use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Bus\Contracts\ChildOperation;

/**
 * Who answers with parts and what each kind of producer allows: a command handler, a hook, a moment or a state event.
 *
 * @deprecated
 */
interface ResultOrigin
{
    /**
     * The producer's method, as refusals name it, such as SendMessageHandler::handle.
     */
    public function method(): string;

    /**
     * Whether the producer is a command handler, the only one whose return may carry a business result.
     */
    public function isCommand(): bool;

    /**
     * The child command bound to this producer's actor, authority and origin as they are now.
     *
     * @param  Command<mixed>  $command
     */
    public function child(Command $command): ChildOperation;

    /**
     * Refuses a fact or a pending state this producer may not give, such as an eleventh effect of a state event.
     */
    public function assertEffectAllowed(Event|AgentState $effect): void;

    /**
     * The stack a pending state this producer gave is pushed onto.
     *
     * @throws HandlerResultRefused for a producer with no stack of its own
     */
    public function pushTarget(): StackTarget;

    /**
     * Records a hook's decision or line; a producer that is no hook refuses it.
     */
    public function recordControl(StateReplyDecision|ContextLine|MessageLine $control): void;

    /**
     * Checks a plain returned value against the producer's result contract and answers it.
     */
    public function result(mixed $value): mixed;

    /**
     * The producer's public answer from its final reply: a command's declared result, or a hook's trace.
     */
    public function finish(mixed $reply): mixed;

    /**
     * Runs the work under this producer's origin, so what it stages keeps that origin.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function during(Closure $work): mixed;
}
