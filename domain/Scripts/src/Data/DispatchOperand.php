<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use Domain\Scripts\Contracts\InstructionRefusalValidator;
use Domain\Scripts\Enums\ScriptOperandType;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * @deprecated
 */
final class DispatchOperand extends ScriptOperand
{
    /**
     * @param  list<DispatchArgument>  $arguments
     */
    public function __construct(
        public readonly string $command,
        #[DataCollectionOf(DispatchArgument::class)]
        public readonly array $arguments,
    ) {
        $this->type = ScriptOperandType::Dispatch;
    }

    public function label(): string
    {
        return $this->command;
    }

    public function refusalFor(InstructionRefusalValidator $refusals, string $keyword): null
    {
        return null;
    }
}
