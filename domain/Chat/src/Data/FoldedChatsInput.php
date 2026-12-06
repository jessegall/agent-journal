<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Domain\Chat\Data\Attributes\Rules\UlidList;
use Spatie\LaravelData\Attributes\Validation\ArrayType;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class FoldedChatsInput extends Data
{
    /**
     * @param  list<string>  $agentIds
     */
    public function __construct(#[ArrayType, Max(20), UlidList]
        public readonly array $agentIds) {}
}
