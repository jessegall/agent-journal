<?php

declare(strict_types=1);

namespace App\Deprecated\States\StateCatalog;

use App\Deprecated\States\AgentState;
use App\Deprecated\States\Exceptions\StateTypeRepeated;
use App\Deprecated\States\Exceptions\StateTypesFrozen;
use App\Deprecated\States\Exceptions\StateTypeUnknown;
use App\Deprecated\States\StateCatalog\Registration\Contracts\StateRegistration as StateRegistrationContract;
use App\Deprecated\States\StateLoading\RegisteredStateType;
use App\Deprecated\Support\Registry;

/**
 * Every state type under its type key. Each domain registers its own state types while it is being built; then it is
 * frozen.
 *
 * @deprecated
 */
final class StateTypeRegistry implements StateRegistrationContract
{
    /**
     * @var Registry<RegisteredStateType>
     */
    private readonly Registry $types;

    private bool $isFrozen = false;

    public function __construct()
    {
        $this->types = Registry::once(StateTypeUnknown::forKey(...), StateTypeRepeated::forKey(...));
    }

    public function register(RegisteredStateType $type): void
    {
        if ($this->isFrozen()) {
            throw StateTypesFrozen::forKey($type->key);
        }

        $this->types->put($type->key, $type);
    }

    public function get(string $typeKey): RegisteredStateType
    {
        return $this->types->get($typeKey);
    }

    /**
     * The one type registered for the state's class, which a new state is pushed as.
     *
     * @throws StateTypeUnknown when no type, or more than one, is registered for the class
     */
    public function typeOf(AgentState $state): RegisteredStateType
    {
        $matching = array_filter(
            $this->types->all(),
            fn (RegisteredStateType $type) => $type->stateClass === $state::class,
        );

        $types = array_values($matching);

        if (! $this->hasTypes($types)) {
            throw StateTypeUnknown::forClass($state::class);
        }

        if ($this->hasConflictingTypes($types)) {
            $typeKeys = array_map(fn (RegisteredStateType $type) => $type->key, $types);

            throw StateTypeUnknown::sharedClass(
                $state::class,
                $typeKeys,
            );
        }

        return $types[0];
    }

    /**
     * @return array<string, RegisteredStateType>
     */
    public function types(): array
    {
        return $this->types->all();
    }

    public function has(string $typeKey): bool
    {
        return $this->types->has($typeKey);
    }

    /**
     * The type keys whose state ticks.
     *
     * @return list<string>
     */
    public function tickingTypeKeys(): array
    {
        $ticking = array_filter($this->types->all(), fn (RegisteredStateType $type) => $type->isTicking());

        return array_keys($ticking);
    }

    public function freeze(): void
    {
        $this->isFrozen = true;
    }

    /** @phpstan-assert-if-true !array{} $types */
    private function hasTypes(mixed $types): bool
    {
        return $types !== [];
    }

    /** @param  array<array-key, mixed>  $types */
    private function hasConflictingTypes(array $types): bool
    {
        return count($types) > 1;
    }

    private function isFrozen(): bool
    {
        return (bool) ($this->isFrozen);
    }
}
