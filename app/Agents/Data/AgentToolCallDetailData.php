<?php

declare(strict_types=1);

namespace App\Agents\Data;

use App\Agents\Models\AgentToolCall;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What one logged tool call sent and got back: the arguments and the answer, each as the JSON text that passed.
 *
 * @deprecated
 */
#[TypeScript]
final class AgentToolCallDetailData extends Data
{
    public function __construct(
        public readonly string $arguments,
        #[MapInputName('result')]
        public readonly string $reply,
    ) {}

    /**
     * The call as its Resource gives it.
     */
    public static function fromAgentToolCall(AgentToolCall $call): self
    {
        return self::from($call->asResource());
    }
}
