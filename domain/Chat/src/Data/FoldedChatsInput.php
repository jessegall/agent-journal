<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Spatie\LaravelData\Attributes\Validation\ArrayType;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class FoldedChatsInput extends Data
{
    /** @param list<string> $agentIds */
    public function __construct(#[ArrayType, Max(20)] public readonly array $agentIds) {}

    /** @return array<string, list<string>> */
    public static function rules(): array
    {
        return ['agentIds.*' => ['ulid']];
    }
}
