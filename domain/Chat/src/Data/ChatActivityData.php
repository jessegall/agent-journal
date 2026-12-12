<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Sessions\Dtos\DriverRunToolCall;
use App\Enums\Icon;
use Domain\Chat\Support\ToolUseLabel;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One tool the chat's agent asked to use, as the chat's inspector lists it: the tool, what it was given in short, its
 * icon, and its whole input and output as JSON text, the output none while the tool has not finished.
 */
#[TypeScript]
final class ChatActivityData extends JournalData
{
    /**
     * @param  Option<string>  $line
     * @param  Option<string>  $output
     */
    public function __construct(
        #[Ulid]
        public readonly string $key,
        public readonly string $label,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $line,
        public readonly Icon $icon,
        public readonly string $input,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $output,
    ) {}

    /**
     * The activity line of a tool call, with what the tool answered, if it has finished.
     */
    public static function fromDriverRunToolCall(DriverRunToolCall $call): self
    {
        $request = $call->request;
        $icon = self::iconOf($request->toolType);
        $label = ToolUseLabel::of($request->toolName->get());

        return new self(
            $request->id,
            $label,
            $request->detail,
            $icon,
            $call->input,
            $call->output,
        );
    }

    /**
     * The icon a tool of the type shows.
     */
    private static function iconOf(ToolType $type): Icon
    {
        return match ($type) {
            ToolType::Read, ToolType::Write => Icon::File,
            ToolType::Shell => Icon::Terminal,
            ToolType::Journal => Icon::Records,
            ToolType::Subagent => Icon::Agents,
            ToolType::Other => Icon::Command,
        };
    }
}
