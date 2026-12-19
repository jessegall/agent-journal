<?php

declare(strict_types=1);

namespace Domain\Scripts\Contracts;

/**
 * Something a script names, with the group its domain gives it, such as Journal.Actors.Scope.Agent.
 */
interface RegisteredName
{
    /**
     * The group, such as Journal.Actors.Scope.
     */
    public function group(): string;

    /**
     * The last part, such as Agent.
     */
    public function key(): string;

    /**
     * The full name, the group and the last part.
     */
    public function name(): string;
}
