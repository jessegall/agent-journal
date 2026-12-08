<?php

declare(strict_types=1);

namespace App\Agents\States\EventDelivery;

use App\Access\StateEvents\StateEventDispatch;
use App\Agents\Models\AgentSession;
use App\Agents\Models\AgentStackRecord;
use App\Resolvers\Agents\ActiveStackResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Agents\HoldingStackResolver;
use App\Resolvers\Agents\LockedActiveStackResolver;
use App\Resolvers\Agents\PushableStackResolver;
use App\States\AgentStack;
use App\States\Contracts\Events\Event;
use App\States\Contracts\StateTypeCatalogue;
use App\States\Contracts\Work\BaseState;
use App\States\Data\StackTarget;
use App\States\Declarations\StateEventRegistry;
use App\States\RootState;
use App\States\ScriptState;
use App\States\StackRestorer;
use App\States\StateTypeCatalogue as StateTypeKeys;
use App\Support\Reflection\Contracts\ReflectorFactory;
use PhpOption\None;
use PhpOption\Option;

/**
 * Restores only captured event targets, under the caller's stack transaction.
 */
final readonly class StateEventStackRestorer
{
    public function __construct(
        private StackRestorer $restorer,
        private StateTypeCatalogue $types,
        private StateEventRegistry $declarations,
        private ReflectorFactory $reflectors,
    ) {}

    /**
     * @return list<StackTarget>
     */
    public function listeningTo(Event $event): array
    {
        $typeKeys = $this->declarations->nativeTypesFor($event);

        if (! $this->hasStateTypes($typeKeys)) {
            return [];
        }

        $root = $this->rootTypeFor($typeKeys);

        $unique = array_unique([...$typeKeys, ...$root]);
        $keys = array_values($unique);

        return HoldingStackResolver::holdingAnyOf($keys)->resolve();
    }

    /**
     * @param  list<string>  $keys
     * @return list<string>
     */
    private function rootTypeFor(array $keys): array
    {
        $types = $this->types->registry();

        foreach ($keys as $key) {
            $type = $types->get($key);

            if ($this->reflectors->isSubclassOf($type->stateClass, BaseState::class)) {
                return [StateTypeKeys::keyOf(RootState::class)];
            }
        }

        return [];
    }

    public function assertOpen(StackTarget $target): void
    {
        PushableStackResolver::forTarget($target)->resolve();
    }

    public function holdsScript(StackTarget $target): bool
    {
        $type = StateTypeKeys::keyOf(ScriptState::class);

        return ActiveStackResolver::forTarget($target)->resolve()
            ->map(fn (AgentStackRecord $record) => $record->frames->holdAnyOf([$type]))
            ->getOrElse(false);
    }

    /**
     * @return Option<AgentStack>
     */
    public function restoreActive(StateEventDispatch $dispatch, StackTarget $target): Option
    {
        $dispatch->assertTargetGranted($target);

        $session = AgentSessionResolver::option($target->sessionId)->locked()->resolve();
        $isRunning = $session->filter(fn (AgentSession $candidate) => $candidate->isActiveFor($target))->isDefined();

        if (! $isRunning) {
            return None::create();
        }

        return LockedActiveStackResolver::forTarget($target)->resolve()->map(
            fn (AgentStackRecord $record) => $this->restorer->restore($record->frames, $record->target),
        );
    }

    /**
     * @param  array<array-key, mixed>  $keys
     *
     * @phpstan-assert-if-true !array{} $keys
     */
    private function hasStateTypes(array $keys): bool
    {
        return $keys !== [];
    }
}
