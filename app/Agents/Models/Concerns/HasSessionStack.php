<?php

declare(strict_types=1);

namespace App\Agents\Models\Concerns;

use App\Agents\Models\AgentStackRecord;
use App\Models\Support\AgentSessionScope;
use App\States\Data\StackTarget;
use Illuminate\Database\Eloquent\Relations\HasOne;
use PhpOption\Option;

/**
 * A session's stack: as the current request sees stacks, or whoever asks, and locked when it is to change.
 *
 * @deprecated
 */
trait HasSessionStack
{
    // ----------[ Getters ]----------

    /**
     * The session's stack for the target, as the current request sees stacks; none when it has none.
     *
     * @return Option<AgentStackRecord>
     */
    public function stackFor(StackTarget $target): Option
    {
        $stack = $this->stack()->first();

        return Option::fromValue($stack)->filter(static fn (AgentStackRecord $found) => $found->isFor($target));
    }

    /**
     * The session's stack for the target whoever asks, as the engine and the system read it; none when it has none.
     *
     * @return Option<AgentStackRecord>
     */
    public function authorizedStackFor(StackTarget $target): Option
    {
        $stack = $this->authorizedStack()->first();

        return Option::fromValue($stack)->filter(static fn (AgentStackRecord $found) => $found->isFor($target));
    }

    /**
     * The session's stack for the target, as the current request sees stacks, locked to change; none when it has none.
     *
     * @return Option<AgentStackRecord>
     */
    public function lockedStackFor(StackTarget $target): Option
    {
        $stack = $this->stack()->locked()->first();

        return Option::fromValue($stack)->filter(static fn (AgentStackRecord $found) => $found->isFor($target));
    }

    /**
     * The session's stack for the target whoever asks, locked to change; none when it has none.
     *
     * @return Option<AgentStackRecord>
     */
    public function lockedAuthorizedStackFor(StackTarget $target): Option
    {
        $stack = $this->authorizedStack()->locked()->first();

        return Option::fromValue($stack)->filter(static fn (AgentStackRecord $found) => $found->isFor($target));
    }

    // ----------[ Relations ]----------

    /**
     * The session's stack, as the current request sees stacks.
     *
     * @return HasOne<AgentStackRecord, $this>
     */
    public function stack(): HasOne
    {
        return $this->hasOne(AgentStackRecord::class, 'session_id');
    }

    /**
     * The session's stack whoever asks.
     *
     * @return HasOne<AgentStackRecord, $this>
     */
    public function authorizedStack(): HasOne
    {
        return $this->hasOne(AgentStackRecord::class, 'session_id')->withoutGlobalScope(AgentSessionScope::class);
    }
}
