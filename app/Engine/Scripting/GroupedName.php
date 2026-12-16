<?php

declare(strict_types=1);

namespace App\Engine\Scripting;

use App\Engine\Scripting\Contracts\RegisteredName;
use Override;

/**
 * A name a script uses, made of the group its domain gives it and the key of what it names.
 */
abstract readonly class GroupedName implements RegisteredName
{
    public function __construct(private string $group) {}

    #[Override]
    public function group(): string
    {
        return $this->group;
    }

    #[Override]
    public function name(): string
    {
        return "{$this->group}.{$this->key()}";
    }
}
