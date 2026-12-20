<?php

declare(strict_types=1);

namespace Domain\Scripts\Contracts;

/**
 * What every condition of a script has: the words it is written with, and what they mean.
 */
interface ScriptCondition
{
    /**
     * What the condition checks, in one sentence for the writer of a script.
     */
    public function help(): string;
}
