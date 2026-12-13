<?php

declare(strict_types=1);

namespace App\Engine\Instructions\Contracts;

/**
 * A domain that fills placeholders of instructions.
 */
interface InstructionPlaceholderProvider
{
    /**
     * The domain's placeholders.
     *
     * @return list<class-string<InstructionPlaceholder>>
     */
    public function instructionPlaceholders(): array;
}
