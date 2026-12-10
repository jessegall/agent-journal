<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Agents;

use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\Layouts\Agents\AgentShowPageLayout;
use App\Deprecated\Http\Pages\Agents\Data\AgentRunFactList;
use App\Deprecated\Http\Pages\Agents\Resolvers\AgentRunFactListDataResolver;
use App\Deprecated\Http\Pages\ListPage\Data\PageComponentData;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An agent's General tab, its own address: what it runs on and the facts about it.
 *
 * @deprecated
 */
#[TypeScript]
class AgentGeneralPage extends AgentShowPageLayout
{
    public const string ROUTE = 'agents.agent';

    #[DataResolver(AgentRunFactListDataResolver::class)]
    public ClosureLazy|AgentRunFactList $facts;

    public static function key(): string
    {
        return 'general';
    }

    public static function label(): string
    {
        return 'General';
    }

    public static function route(): string
    {
        return self::ROUTE;
    }

    public static function position(): int
    {
        return 0;
    }

    public static function countFor(string $targetId): Optional
    {
        return Optional::create();
    }

    protected function tabComponent(): PageComponentData
    {
        return new PageComponentData(null, 'pages/agents/partials/AgentGeneralTab');
    }
}
