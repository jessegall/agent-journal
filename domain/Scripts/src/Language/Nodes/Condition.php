<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Nodes;

/**
 * A condition of a script: true or false for the objects it reads.
 */
interface Condition
{
    /**
     * Whether the condition holds for the objects.
     *
     * @param  array<string, mixed>  $objects
     * @return bool
     */
    public function holds(array $objects): bool;

    /**
     * The fields the condition reads.
     *
     * @return list<Operand>
     */
    public function operands(): array;
}
