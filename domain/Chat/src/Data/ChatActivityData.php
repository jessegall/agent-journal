<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Casts\OptionCast;
use App\Drivers\HookPayload;
use App\Engine\Data\JournalData;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Sessions\Dtos\DriverRunToolCall;
use App\Engine\Sessions\Resources\DriverRunHookCallResource;
use App\Http\Enums\Icon;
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
     * The activity line of a tool call, with the call made when the tool finished, if it has.
     */
    public static function fromDriverRunToolCall(DriverRunToolCall $call): self
    {
        $request = $call->request;
        $finish = $call->finish;
        $icon = self::iconOf($request->toolType);
        $label = ToolUseLabel::of($request->toolName->get());
        $input = HookPayload::fromArray($request->payload)->toolInputJson();
        $output = $finish->map(self::outputOf(...));

        return new self(
            $request->id,
            $label,
            $request->detail,
            $icon,
            $input,
            $output,
        );
    }

    /**
     * What the tool answered, as JSON text.
     */
    private static function outputOf(DriverRunHookCallResource $finish): string
    {
        return HookPayload::fromArray($finish->payload)->responseJson();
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
