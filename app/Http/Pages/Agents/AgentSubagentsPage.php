<?php

declare(strict_types=1);

namespace App\Http\Pages\Agents;

use App\Agents\Models\Agent;
use App\Http\Pages\Agents\Resolvers\AgentSubagentsResolver;
use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ListPage\Data\ListPageRowData;
use App\Http\Pages\ListPage\Data\PageComponentData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An agent's Subagents tab: the subagents it started, each opening its own page.
 */
#[TypeScript]
final class AgentSubagentsPage extends AgentShowPage
{
    public const string ROUTE = 'agents.subagents';

    /**
     * @var list<ListPageRowData>
     */
    #[Resolver(AgentSubagentsResolver::class), DataCollectionOf(ListPageRowData::class)]
    public array $subagents;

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
        return count(Agent::findSubagentsOf($targetId));
    }

    protected function tabComponent(): PageComponentData
    {
        return new PageComponentData(null, 'pages/agents/partials/AgentSubagentsTab');
    }
}
