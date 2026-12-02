<?php

declare(strict_types=1);

namespace App\States;

use App\Bus\Answers\AnswerFrame;
use App\Bus\Answers\AnswerWork;
use App\Bus\Answers\HandlerAnswer;
use App\Bus\Contracts\AnswerOrigin;
use App\Bus\Contracts\ChildOperation;
use App\Bus\Contracts\Command;
use App\Bus\Exceptions\HandlerAnswerRefused;
use App\Drivers\Hooks\Enums\AnswerType;
use App\States\Contracts\Events\Event;
use App\States\Data\StackTarget;
use App\States\Decisions\ContextLine;
use App\States\Decisions\MessageLine;
use App\States\Exceptions\StateAnswerRefused;
use App\Support\Decisions\Decision;
use Closure;

/**
 * A state's method for a fact or a moment of its frame's life as an answer origin: it keeps the commands, facts and
 * states it answered with, in order, for its caller to run; at most a limit of them, the terminal value not counted.
 * A delegate is the empty answer; any other hook control or value is refused, naming the method.
 */
final class KeptAnswerOrigin implements AnswerOrigin
{
    /**
     * @var list<Command<mixed>|Event|AgentState>
     */
    private array $effects = [];

    private function __construct(private readonly string $method, private readonly int $mostEffects) {}

    /**
     * The origin of the method after its answer was driven through the answer frame, keeping at most the limit.
     *
     * @throws StateAnswerRefused
     * @throws HandlerAnswerRefused when it answered an array
     */
    public static function answering(mixed $answer, string $method, int $mostEffects): self
    {
        $origin = new self($method, $mostEffects);
        HandlerAnswer::drive(new AnswerFrame($origin, AnswerWork::keptByOrigin()), $answer);

        return $origin;
    }

    public function method(): string
    {
        return $this->method;
    }

    public function isCommand(): bool
    {
        return false;
    }

    /**
     * The command is kept for the guarded delivery, which checks its origin under the command's own locks.
     */
    public function child(Command $command): ChildOperation
    {
        return new KeptChild(function () use ($command): null {
            $this->keep($command);

            return null;
        });
    }

    public function assertEffectAllowed(Event|AgentState $effect): void
    {
        $this->keep($effect);
    }

    /**
     * Its states are kept, never queued, so no stack is asked of it.
     */
    public function pushTarget(): StackTarget
    {
        throw HandlerAnswerRefused::at($this->method, null, 'a kept answer queues no push');
    }

    /**
     * @throws StateAnswerRefused
     */
    public function recordControl(Decision|ContextLine|MessageLine $control): void
    {
        if ($control instanceof Decision && $control->answerType() === AnswerType::Delegate) {
            return;
        }

        throw StateAnswerRefused::notAnEffect($this->method, $control);
    }

    /**
     * @throws StateAnswerRefused
     */
    public function result(mixed $value): mixed
    {
        if ($value !== null) {
            throw StateAnswerRefused::notAnEffect($this->method, $value);
        }

        return null;
    }

    public function finish(mixed $reply): mixed
    {
        return null;
    }

    public function during(Closure $work): mixed
    {
        return $work();
    }

    /**
     * The commands, facts and states the method answered with, in order.
     *
     * @return list<Command<mixed>|Event|AgentState>
     */
    public function effects(): array
    {
        return $this->effects;
    }

    /**
     * @param  Command<mixed>|Event|AgentState  $effect
     *
     * @throws StateAnswerRefused
     */
    private function keep(Command|Event|AgentState $effect): void
    {
        $this->effects[] = $effect;

        if (count($this->effects) > $this->mostEffects) {
            throw StateAnswerRefused::tooMany($this->method, count($this->effects), $this->mostEffects);
        }
    }
}
