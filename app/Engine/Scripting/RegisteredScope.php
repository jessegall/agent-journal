<?php

declare(strict_types=1);

namespace App\Engine\Scripting;

use App\Engine\Scripting\Contracts\ScriptScope;
use Override;

/**
 * A scope with the group its domain gives it, such as Journal.Actors.Scope.
 */
final readonly class RegisteredScope extends GroupedName
{
    public function __construct(string $group, public ScriptScope $scope)
    {
        parent::__construct($group);
    }

    #[Override]
    public function key(): string
    {
        return $this->scope::key();
    }
}
