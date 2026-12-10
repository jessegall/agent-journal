<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chat;

use App\Agents\Data\AgentToolCallDetailData;
use App\Agents\Data\AgentToolCallsData;
use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\Enums\PageData;
use Domain\Chat\Http\Layouts\Chat\ChatChildPageLayout;
use Domain\Chat\Http\Pages\Chat\Resolvers\AgentToolCallsDataResolver;
use Domain\Chat\Http\Pages\Chat\Resolvers\ToolCallDataResolver;
use Inertia\LiveProp;
use Inertia\OptionalProp;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A chat with one of its agents' Activity open beside it, at its own address.
 *
 * @deprecated
 */
#[TypeScript]
final class ChatActivityPage extends ChatChildPageLayout
{
    public const string ROUTE = 'chat.agent-activity';

    #[DataResolver(AgentToolCallsDataResolver::class, invalidatedBy: [PageData::ToolCalls])]
    public LiveProp|AgentToolCallsData $activity;

    /**
     * The tool call a line opens, read only by the reload that opens it.
     */
    #[DataResolver(ToolCallDataResolver::class)]
    public OptionalProp|AgentToolCallDetailData $toolCall;

    public static function key(): string
    {
        return 'activity';
    }

    public static function label(): string
    {
        return 'Recent activity';
    }

    public static function route(): string
    {
        return self::ROUTE;
    }

    public static function position(): int
    {
        return 10;
    }

    protected static function panelComponentPath(): string
    {
        return 'components/toolLog/AgentActivityView';
    }
}
