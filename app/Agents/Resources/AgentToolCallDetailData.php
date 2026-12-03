<?php

declare(strict_types=1);

namespace App\Agents\Resources;

use App\Agents\Models\AgentToolCall;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What one logged tool call sent and got back: the arguments and the answer, each as the JSON text that passed.
 */
#[TypeScript]
final class AgentToolCallDetailData extends Resource
{
    public function __construct(
        public readonly string $arguments,
        public readonly string $answer,
    ) {}

    public static function fromAgentToolCall(AgentToolCall $call): self
    {
        return new self($call->arguments, $call->answer);
    }
}
