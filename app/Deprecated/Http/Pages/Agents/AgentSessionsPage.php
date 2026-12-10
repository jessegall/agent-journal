<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Agents;

use App\Agents\Data\AgentSessionListItemData;
use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\Layouts\Agents\AgentShowPageLayout;
use App\Deprecated\Http\Pages\Agents\Resolvers\AgentSessionItemsDataResolver;
use App\Deprecated\Http\Pages\Agents\Resolvers\SessionHistoryResolver;
use App\Deprecated\Http\Pages\ListPage\Data\PageComponentData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An agent's Session history tab: every session it ran under, newest first.
 *
 * @deprecated
 */
#[TypeScript]
final class AgentSessionsPage extends AgentShowPageLayout
{
    public const string ROUTE = 'agents.sessions';

    /**
     * @var ClosureLazy|list<AgentSessionListItemData>
     */
    #[DataResolver(AgentSessionItemsDataResolver::class), DataCollectionOf(AgentSessionListItemData::class)]
    public ClosureLazy|array $sessionItems;

    public static function key(): string
    {
        return 'sessions';
    }

    public static function label(): string
    {
        return 'Session history';
    }

    public static function route(): string
    {
        return self::ROUTE;
    }

    public static function position(): int
    {
        return 30;
    }

    public static function countFor(string $targetId): int
    {
        return count(SessionHistoryResolver::ofAgent($targetId)->resolve());
    }

    protected function tabComponent(): PageComponentData
    {
        return new PageComponentData(null, 'pages/agents/partials/AgentSessionsTab');
    }
}
