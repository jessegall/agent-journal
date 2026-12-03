<?php

declare(strict_types=1);

namespace App\Agents\Data;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One call in an agent's tool call log, opened to read what was sent and answered.
 */
#[TypeScript]
final class AgentToolCallInput extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $agentId,
        #[Ulid]
        public readonly string $callId,
    ) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'agentId' => [
                'required',
                'string',
                'max:64',
            ],
            'callId' => [
                'required',
                'string',
                'max:64',
            ],
        ];
    }
}
