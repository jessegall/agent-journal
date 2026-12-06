<?php

declare(strict_types=1);

namespace App\States;

use App\Bus\Contracts\StatePushOwner;
use App\Resolvers\Agents\AgentStackRecordResolver;
use App\States\Data\StackTarget;
use App\States\Mutations\StatePush;
use Illuminate\Container\Attributes\Scoped;
use PhpOption\Option;

/**
 * The stack owner of an attempt's answer pushes: one working stack per target, locked and restored at its first push,
 * every later push building on it and keeping changed values even when the frame ids stay, saved once, after the
 * attempt's other work. The row lock keeps the version from going stale before the save.
 */
#[Scoped]
final class StackStatePushService implements StatePushOwner
{
    /**
     * The working stacks of each attempt, by target, in the order their first push came; a failed attempt's stacks
     * are never saved, as a new attempt has a new name.
     *
     * @var array<string, array<string, WorkingStack>>
     */
    private array $working = [];

    public function __construct(
        private readonly StatePush $statePush,
        private readonly StackRestorer $restorer,
    ) {}

    public function prepare(string $attempt, StackTarget $target, AgentState $state): void
    {
        $key = "{$target->agentId}:{$target->sessionId}";
        $working = $this->working[$attempt][$key] ?? $this->open($target);
        $prepared = $this->statePush->prepare($working->current, $state);
        $this->working[$attempt][$key] = $working->with($prepared);
    }

    public function persistNext(string $attempt): bool
    {
        $key = array_key_first(Option::fromArraysValue($this->working, $attempt)->getOrElse([]));

        if ($key === null) {
            unset($this->working[$attempt]);

            return false;
        }

        $working = $this->working[$attempt][$key];
        unset($this->working[$attempt][$key]);
        $this->statePush->settle($working->target, $working->record, $working->saved, $working->current);

        return true;
    }

    private function open(StackTarget $target): WorkingStack
    {
        $record = AgentStackRecordResolver::locking()->openAuthorizedFor($target)->resolve();
        $saved = $this->restorer->restore($record->frames, $record->target);

        return new WorkingStack($target, $record, $saved, $saved);
    }
}
