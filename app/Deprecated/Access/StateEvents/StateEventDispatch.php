<?php

declare(strict_types=1);

namespace App\Deprecated\Access\StateEvents;

use App\Deprecated\States\Contracts\Events\Event;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\Exceptions\StackTargetRefused;
use Illuminate\Support\Str;
use PhpOption\None;
use PhpOption\Option;
use App\Deprecated\Access\StateEvents\StateEventAudience;

/**
 * One dispatch of an application event and the scope it captured.
 *
 * @deprecated
 */
final readonly class StateEventDispatch
{
    public string $id;

    /**
     * @var Option<StateEventAudience>
     */
    public Option $scriptAudience;

    /**
     * @param  Option<StateEventAudience>  $audience
     * @param  Option<StateEventAudience>|null  $scriptAudience
     * @param  list<StackTarget>  $listening  the stacks the fact reaches because one of their states listens for it
     */
    public function __construct(
        public Event $event,
        public Option $audience,
        public bool $isAfterCommit = false,
        public array $listening = [],
        Option|null $scriptAudience = null,
    ) {
        $this->id = (string) Str::ulid();
        $this->scriptAudience = Option::fromValue($scriptAudience)->getOrCall(None::create(...));
    }

    public function scheduledAfterCommit(): self
    {
        return clone ($this, ['isAfterCommit' => true]);
    }

    /**
     * The same dispatch reaching also the listening stacks the caller did not admit.
     *
     * @param  list<StackTarget>  $listening
     */
    public function withListening(array $listening): self
    {
        $waiting = collect($listening)->reject(fn (StackTarget $target) => $this->admits($target))->all();
        $unadmitted = array_values($waiting);

        return clone ($this, ['listening' => $unadmitted]);
    }

    /**
     * Every stack the fact reaches: the admitted ones, then the listening ones.
     *
     * @return list<StackTarget>
     */
    public function targets(): array
    {
        $admitted = $this->audience->map(fn (StateEventAudience $audience) => $audience->targets)->getOrElse([]);

        return [
            ...$admitted,
            ...$this->listening,
        ];
    }

    /**
     * Whether the caller admitted the stack, so what its states answer runs under the caller.
     */
    public function admits(StackTarget $target): bool
    {
        return $this->audience
            ->filter(fn (StateEventAudience $audience) => $audience->allowsTarget($target))
            ->isDefined();
    }

    /**
     * @return Option<StateEventAudience>
     */
    public function scriptAudienceFor(StackTarget $target): Option
    {
        return $this->scriptAudience->filter(fn (StateEventAudience $audience) => $audience->allowsTarget($target));
    }

    public function assertTargetGranted(StackTarget $target): void
    {
        $listens = array_any($this->listening, fn (StackTarget $listening) => $listening->isSameAs($target));

        if ($this->hasNoInterestedTarget($target, $listens)) {
            throw StackTargetRefused::forTarget($target->description());
        }
    }

    private function hasNoInterestedTarget(StackTarget $target, bool $listens): bool
    {
        return ! $this->admits($target) && ! $listens;
    }
}
