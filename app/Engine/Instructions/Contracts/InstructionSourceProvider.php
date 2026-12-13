<?php

declare(strict_types=1);

namespace App\Engine\Instructions\Contracts;

/**
 * A domain that has instructions for agents.
 */
interface InstructionSourceProvider
{
    /**
     * The domain's sources of instructions.
     *
     * @return list<class-string<InstructionSource>>
     */
    public function instructionSources(): array;
}
