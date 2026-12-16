<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Sessions\Dto\DriverRunToolCall;
use App\Enums\Icon;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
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
     * @param  string  $key
     * @param  string  $label
     * @param  Option<string>  $line
     * @param  Icon  $icon
     * @param  Option<string>  $input  none for a tool whose input is not shown
     * @param  Option<string>  $output
     */
    public function __construct(
        #[Ulid]
        public readonly string $key,
        public readonly string $label,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $line,
        public readonly Icon $icon,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $input,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $output,
    ) {}

    /**
     * The activity line of a tool call, under the words for its tool, with what the tool answered, if it has finished;
     * a call of one of the journal's own tools shows by its words alone, as its input and answer can hold a record's text.
     */
    public static function ofToolCall(DriverRunToolCall $call, string $label): self
    {
        $request = $call->request;
        $icon = self::iconOf($request->toolType);

        if ($request->toolType->is(ToolType::Journal)) {
            return new self(
                $request->id,
                $label,
                None::create(),
                $icon,
                None::create(),
                None::create(),
            );
        }

        return new self(
            $request->id,
            $label,
            $request->detail,
            $icon,
            new Some($call->input),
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
