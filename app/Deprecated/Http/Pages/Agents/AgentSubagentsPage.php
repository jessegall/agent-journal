<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Agents;

use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\Layouts\Agents\AgentShowPageLayout;
use App\Deprecated\Http\Pages\Agents\Resolvers\AgentSubagentItemsDataResolver;
use App\Deprecated\Http\Pages\Agents\Resolvers\SubagentListResolver;
use App\Deprecated\Http\Pages\ListPage\Data\ListPageItemData;
use App\Deprecated\Http\Pages\ListPage\Data\PageComponentData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An agent's Subagents tab: the subagents it started, each opening its own page.
 *
 * @deprecated
 */
#[TypeScript]
final class AgentSubagentsPage extends AgentShowPageLayout
{
    public const string ROUTE = 'agents.subagents';

    /**
     * @var ClosureLazy|list<ListPageItemData>
     */
    #[DataResolver(AgentSubagentItemsDataResolver::class), DataCollectionOf(ListPageItemData::class)]
    public ClosureLazy|array $subagentItems;

    public static function key(): string
    {
        return 'subagents';
    }

    public static function label(): string
    {
        return 'Subagents';
    }

    public static function route(): string
    {
        return self::ROUTE;
    }

    public static function position(): int
    {
        return 40;
    }

    public static function countFor(string $targetId): int
    {
        return count(SubagentListResolver::ofAgent($targetId)->resolve());
    }

    protected function tabComponent(): PageComponentData
    {
        return new PageComponentData(null, 'pages/agents/partials/AgentSubagentsTab');
    }
}
