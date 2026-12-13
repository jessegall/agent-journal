<?php

declare(strict_types=1);

namespace App\Engine\Instructions\Contracts;

/**
 * A domain that leaves pieces of instructions out for some actors.
 */
interface InstructionFilterProvider
{
    /**
     * The domain's filters of instructions.
     *
     * @return list<class-string<InstructionFilter>>
     */
    public function instructionFilters(): array;
}
