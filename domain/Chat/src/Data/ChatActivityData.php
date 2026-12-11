<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Casts\OptionCast;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Sessions\Resources\DriverRunHookCallResource;
use App\Http\Enums\Icon;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One tool the chat's agent asked to use, as the chat's side panel lists it: the tool, what it was given and its icon.
 */
#[TypeScript]
final class ChatActivityData extends Data
{
    /**
     * @param  Option<string>  $line
     */
    public function __construct(
        #[Ulid]
        public readonly string $key,
        public readonly string $label,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $line,
        public readonly Icon $icon,
    ) {}

    /**
     * The activity line of a tool request.
     */
    public static function ofToolRequest(DriverRunHookCallResource $call): self
    {
        $icon = self::iconOf($call->toolType);
        $label = $call->toolName->get();

        return new self($call->id, $label, $call->detail, $icon);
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
