<?php

declare(strict_types=1);

namespace App\Scripts\Data;

use App\Profiles\Dtos\ProfileDefinition;
use Domain\Scripts\Enums\ScriptOperandType;
use App\Scripts\Contracts\InstructionRefusalCheck;
use Spatie\LaravelData\Attributes\DataCollectionOf;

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

    public function refusalFor(InstructionRefusalCheck $refusals, ProfileDefinition $profile, string $keyword): null
    {
        return null;
    }
}
