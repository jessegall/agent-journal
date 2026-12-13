<?php

declare(strict_types=1);

namespace App\Engine\Scripting;

use App\Engine\Scripting\Contracts\RegisteredName;
use App\Engine\Scripting\Contracts\ScriptScope;
use Override;

/**
 * A scope with the group its domain gives it, such as Journal.Actors.Scope.
 */
final readonly class RegisteredScope implements RegisteredName
{
    public function __construct(private string $group, public ScriptScope $scope) {}

    #[Override]
    public function group(): string
    {
        return $this->group;
    }

    #[Override]
    public function key(): string
    {
        return $this->scope::key();
    }

    #[Override]
    public function name(): string
    {
        return "{$this->group}.{$this->key()}";
    }
}
