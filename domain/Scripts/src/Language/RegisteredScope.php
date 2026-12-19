<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use Domain\Scripts\Contracts\ScriptScope;
use Override;

/**
 * A scope with its group, such as Journal.Actors.Scope.
 */
final readonly class RegisteredScope extends GroupedName
{
    public function __construct(public ScriptScope $scope)
    {
        parent::__construct($scope);
    }

    /**
     * Whether it holds actors of the type, such as Agent.
     */
    public function holds(string $actorType): bool
    {
        return in_array($actorType, $this->scope->recipients(), true);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function section(): string
    {
        return 'Scope';
    }
}
