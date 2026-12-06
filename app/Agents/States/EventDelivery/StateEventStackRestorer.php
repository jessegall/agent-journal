<?php

declare(strict_types=1);

namespace App\Agents\States\EventDelivery;

use App\Access\StateEvents\StateEventDispatch;
use App\Agents\Models\AgentStackRecord;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Agents\AgentStackRecordResolver;
use App\Scripts\States\ProfileScriptState;
use App\States\AgentStack;
use App\States\Contracts\Events\Event;
use App\States\Contracts\StateTypeCatalogue;
use App\States\Contracts\Work\BaseState;
use App\States\Data\StackTarget;
use App\States\Declarations\StateEventRegistry;
use App\States\RootState;
use App\States\StackRestorer;
use App\States\StateTypeRegistryCache as StateTypeKeys;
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

        if ($typeKeys === []) {
            return [];
        }

        $types = $this->types->registry();

        foreach ($typeKeys as $key) {
            if ($this->reflectors->isSubclassOf($types->get($key)->stateClass, BaseState::class)) {
                $typeKeys[] = StateTypeKeys::keyOf(RootState::class);

                break;
            }
        }

        $unique = array_unique($typeKeys);
        $keys = array_values($unique);

        return AgentStackRecordResolver::targetsHolding($keys)->resolve();
    }

    public function assertOpen(StackTarget $target): void
    {
        AgentStackRecordResolver::locking()->openAuthorizedFor($target)->resolve();
    }

    public function holdsScript(StackTarget $target): bool
    {
        $type = StateTypeKeys::keyOf(ProfileScriptState::class);

        return AgentStackRecordResolver::activeFor($target)->resolve()
            ->map(fn (AgentStackRecord $record) => $record->frames->holdAnyOf([$type]))
            ->getOrElse(false);
    }

    /**
     * @return Option<AgentStack>
     */
    public function restoreActive(StateEventDispatch $dispatch, StackTarget $target): Option
    {
        $dispatch->assertTargetGranted($target);

        if (! AgentSessionResolver::locking()->isTargetRunning($target)->resolve()) {
            return None::create();
        }

        return AgentStackRecordResolver::locking()->activeAuthorizedFor($target)->resolve()->map(
            fn (AgentStackRecord $record) => $this->restorer->restore($record->frames, $record->target),
        );
    }
}
