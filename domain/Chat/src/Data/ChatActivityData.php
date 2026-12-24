<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Options\Option;
use App\Engine\Sessions\Dto\DriverRunToolCall;
use App\Enums\Icon;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One tool the chat's agent used, as the chat's inspector lists it: the tool, what it was given in short, its
 * icon, and its whole input and output as JSON text, the output none while the tool has not finished.
 */
#[TypeScript]
final class ChatActivityData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $label
     * @param  Option<string>  $line
     * @param  Icon  $icon
     * @param  string  $input
     * @param  Option<string>  $output
     * @param  Option<string>  $refusal  why the journal refused the call; none when it let it through
     */
    public function __construct(
        #[Ulid]
        public readonly string $key,
        public readonly string $label,
        public readonly Option $line,
        public readonly Icon $icon,
        public readonly string $input,
        public readonly Option $output,
        public readonly Option $refusal,
    ) {}

    /**
     * The activity line of a tool call, under the words for its tool, with its whole input and what the tool answered,
     * if it has finished.
     */
    public static function ofToolCall(DriverRunToolCall $call, string $label): self
    {
        $request = $call->request;

        return new self(
            $request->id,
            $label,
            $request->detail,
            self::iconOf($request->toolType),
            $call->input,
            $call->output,
            $request->refusal,
        );
    }

    /**
     * The icon a tool of the type shows.
     */
    private static function iconOf(ToolType $type): Icon
    {
        return match ($type) {
            ToolType::Read, ToolType::Write => Icon::File,
            ToolType::Web => Icon::Link,
            ToolType::Shell => Icon::Terminal,
            ToolType::Journal => Icon::Records,
            ToolType::Subagent => Icon::Agents,
            ToolType::Skill => Icon::Book,
            ToolType::Other => Icon::Command,
        };
    }
}
