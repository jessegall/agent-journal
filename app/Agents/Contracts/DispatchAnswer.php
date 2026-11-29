<?php

declare(strict_types=1);

namespace App\Agents\Contracts;

/**
 * What a parent's dispatch of a subagent answers: the subagent started, or a request waiting for the owner.
 */
interface DispatchAnswer
{
    /**
     * The answer as the parent's tool reads it, field by field.
     *
     * @return array<string, string>
     */
    public function fields(): array;
}
