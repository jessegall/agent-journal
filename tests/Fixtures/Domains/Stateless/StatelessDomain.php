<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\Stateless;

use App\Engine\Domains\DependencyDeclaration;
use App\Deprecated\Domains\Concerns\HasStates;
use App\Deprecated\Domains\Domain;

/**
 * A fixture domain that uses the states trait without declaring states.
 */
final class StatelessDomain extends Domain
{
    use HasStates;

    public function description(): string
    {
        return 'A fixture domain that boots states it never declares.';
    }

    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }
}
