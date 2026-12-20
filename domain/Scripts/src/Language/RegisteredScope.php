<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use Domain\Scripts\Attributes\ScopeName;
use Domain\Scripts\Contracts\RegisteredName;
use Domain\Scripts\Contracts\ScriptScope;
use Override;

/**
 * A scope with its name: every scope chooses actors, so it stands in their group.
 */
final readonly class RegisteredScope implements RegisteredName
{
    /**
     * The group every scope stands in.
     */
    private const string GROUP = 'Journal.Actors.Scope';

    public function __construct(public ScriptScope $scope) {}

    /**
     * Whether it holds actors of the type, such as Agent.
     */
    public function holds(string $actorType): bool
    {
        return in_array($actorType, $this->scope->recipients(), true);
    }

    /**
     * Whether it holds actors the trigger happens for.
     */
    public function reaches(RegisteredTrigger $trigger): bool
    {
        return array_any($this->scope->recipients(), $trigger->happensFor(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function group(): string
    {
        return self::GROUP;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return ScopeName::of($this->scope)->key;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function name(): string
    {
        return self::GROUP.'.'.$this->key();
    }
}
