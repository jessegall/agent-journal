<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Agents\Sheets;

use App\Agents\Data\AgentToolCallDetailData;
use App\Agents\Data\AgentToolCallsData;
use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Pages\ListPage\Data\PageComponentData;
use Domain\Chat\Http\Layouts\Agents\AgentSheetPageLayout;
use Domain\Chat\Http\Pages\Chat\Resolvers\AgentToolCallsDataResolver;
use Domain\Chat\Http\Pages\Chat\Resolvers\ToolCallDataResolver;
use Inertia\LiveProp;
use Inertia\OptionalProp;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An agent's page with its Recent activity open in a sheet beside it, at its own address.
 *
 * @deprecated
 */
#[TypeScript]
final class AgentActivitySheetPage extends AgentSheetPageLayout
{
    public const string ROUTE = 'agents.activity';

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

    protected static function sheetComponent(): PageComponentData
    {
        return new PageComponentData('Chat', 'components/toolLog/AgentActivityView');
    }
}
