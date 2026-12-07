<?php

declare(strict_types=1);

namespace App\Bus\Results;

use App\Bus\Contracts\ChildOperation;
use App\Bus\Contracts\Events\FactStaging;
use App\Bus\Contracts\Events\RepliedAtOnce;
use App\Bus\Contracts\ResultOrigin;
use App\Bus\Contracts\StatePushOwner;
use App\Bus\Dtos\QueuedCommand;
use App\Bus\Dtos\QueuedPush;
use App\Bus\Effects\EffectStack;
use App\Bus\EventUnit;
use App\Bus\Exceptions\EventUnitRefused;
use App\Bus\Exceptions\HandlerResultRefused;
use App\States\AgentState;
use App\States\Contracts\Events\Event;
use Closure;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * The work one transaction attempt still owes its producers: queued child commands and pending pushes, each first in
 * first out, and the count of parts the attempt accepted. Facts are not queued here: they take their place in the
 * active unit's ordered stream as they are accepted.
 */
final class ResultWork
{
    /**
     * The most parts, terminals and queued items one attempt accepts; a retry counts afresh.
     */
    public const int PIECES_PER_ATTEMPT_LIMIT = 4096;

    /**
     * @var list<QueuedCommand>
     */
    private array $commands = [];

    /**
     * @var list<QueuedPush>
     */
    private array $pushes = [];

    public readonly EffectStack $effects;

    private int $pieces = 0;

    private int $sequence = 0;

    private bool $isFinishing = false;

    /**
     * The attempt's own name, which its stack pushes are prepared and saved under.
     */
    private readonly string $attempt;

    private function __construct(
        private readonly EventUnit|null $unit,
        private readonly bool $isKeptByOrigin,
        EffectStack $effects,
        private readonly FactStaging|null $outsideDelivery = null,
    ) {
        $this->attempt = bin2hex(random_bytes(8));
        $this->effects = $effects;
    }

    public static function of(EventUnit $unit, EffectStack $effects): self
    {
        return new self($unit, false, $effects);
    }

    /**
     * Work with no transaction around it: a plain result passes, a fact goes out at once, later work is refused.
     */
    public static function outsideUnit(FactStaging $delivery): self
    {
        return new self(null, false, new EffectStack(), $delivery);
    }

    /**
     * Work whose origin keeps every fact and pending state it allowed, in order, for its caller to answer with: a
     * hook's walk, which publishes its parts once it is decided.
     */
    public static function keptByOrigin(): self
    {
        return new self(null, true, new EffectStack());
    }

    /**
     * Counts one accepted part, and refuses the one past the attempt's limit.
     *
     * @throws HandlerResultRefused
     */
    public function charge(ResultOrigin $origin, mixed $piece): void
    {
        $this->chargeTurn($origin->method(), $piece);
    }

    /**
     * Counts one turn of the attempt's finish, such as one transaction listener's occurrence, against the same limit.
     *
     * @throws HandlerResultRefused
     */
    public function chargeTurn(string $turn, mixed $piece): void
    {
        $this->pieces++;

        if ($this->pieces > self::PIECES_PER_ATTEMPT_LIMIT) {
            $reason = 'the attempt accepted '.self::PIECES_PER_ATTEMPT_LIMIT.' parts already';

            throw HandlerResultRefused::at($turn, $piece, $reason);
        }
    }

    /**
     * Refuses to go on when the attempt spent its limit or the unit failed.
     *
     * @throws EventUnitRefused
     */
    public function assertHealthy(EventUnit $unit): void
    {
        $this->effects->assertHealthy();

        if ($this->cannotKeepMorePieces($unit)) {
            throw EventUnitRefused::failedBeforeCommit('the attempt');
        }
    }

    public function enqueueCommand(ResultOrigin $origin, ChildOperation $child): void
    {
        $this->unitFor($origin);
        $this->commands[] = new QueuedCommand($origin, $child, $this->sequence++);
    }

    public function enqueueAfterCommit(ResultOrigin $origin, ChildOperation|ShouldQueue $work): void
    {
        $this->unitFor($origin)->defer($work);
    }

    /**
     * Stages the fact in the active unit's ordered stream at once, under its producer's origin.
     */
    public function enqueueEvent(ResultOrigin $origin, Event $event): void
    {
        if ($this->isKeptByOrigin()) {
            return;
        }

        if ($this->hasOutsideDelivery()) {
            $origin->during(fn () => $this->outsideDelivery->deliver($event, null));

            return;
        }

        $unit = $this->unitFor($origin);

        // A fact its listeners answer at once is delivered now, so the yield that gave it resumes with the answer.
        if ($this->isRepliedAtOnce($event)) {
            $origin->during(fn () => $unit->deliverAtOnce($event));

            return;
        }

        $origin->during(fn () => $unit->stage($event));
    }

    public function enqueuePush(ResultOrigin $origin, AgentState $state): void
    {
        if ($this->isKeptByOrigin()) {
            return;
        }

        $this->unitFor($origin);
        $this->pushes[] = new QueuedPush($origin, $state, $this->sequence++);
    }

    /**
     * Runs the oldest queued child command, if one waits, and answers whether it ran one.
     */
    public function runNextCommand(): bool
    {
        $next = array_shift($this->commands);

        if ($next === null) {
            return false;
        }

        $next->child->execute();

        return true;
    }

    /**
     * Takes the oldest pending push off its queue; none while none waits.
     */
    public function takeNextPush(): QueuedPush|null
    {
        return array_shift($this->pushes);
    }

    /**
     * Prepares the oldest pending push on its target's working stack, if one waits, and answers whether it did.
     */
    public function prepareNextPush(StatePushOwner $pushes): bool
    {
        $next = $this->takeNextPush();

        if ($next === null) {
            return false;
        }

        $pushes->prepare($this->attempt, $next->origin->pushTarget(), $next->state);

        return true;
    }

    /**
     * Saves the attempt's oldest prepared working stack, if one waits, and answers whether it did.
     */
    public function persistNextPreparedPush(StatePushOwner $pushes): bool
    {
        return $pushes->persistNext($this->attempt);
    }

    public function isFinishing(): bool
    {
        return $this->isFinishing;
    }

    /**
     * Runs the finish of the attempt, marked as finishing until it ends, so a finish never runs inside itself.
     *
     * @param  Closure(): void  $finish
     */
    public function finishing(Closure $finish): void
    {
        $this->isFinishing = true;

        try {
            $finish();
        } finally {
            $this->isFinishing = false;
        }
    }

    /**
     * @throws EventUnitRefused
     */
    private function unitFor(ResultOrigin $origin): EventUnit
    {
        if ($this->unit === null) {
            throw EventUnitRefused::resultOutsideUnit($origin->method());
        }

        return $this->unit;
    }

    /** @phpstan-assert-if-true RepliedAtOnce $event */
    private function isRepliedAtOnce(Event $event): bool
    {
        return $event instanceof RepliedAtOnce;
    }

    private function cannotKeepMorePieces(\App\Bus\EventUnit $unit): bool
    {
        return $this->pieces > self::PIECES_PER_ATTEMPT_LIMIT || $unit->hasFailed();
    }

    private function isKeptByOrigin(): bool
    {
        return (bool) ($this->isKeptByOrigin);
    }

    /**
     * @phpstan-assert-if-true =null $this->unit
     * @phpstan-assert-if-true !=null $this->outsideDelivery
     */
    private function hasOutsideDelivery(): bool
    {
        return $this->unit === null && $this->outsideDelivery !== null;
    }
}
