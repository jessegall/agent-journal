<?php

declare(strict_types=1);

namespace App\Http\Pages\Agents;

use App\Http\Layouts\Agents\AgentShowPageLayout;
use App\Http\Pages\Agents\Data\AgentRunFacts;
use App\Http\Pages\Agents\Resolvers\AgentRunFactsResolver;
use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ListPage\Data\PageComponentData;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An agent's General tab, its own address: what it runs on and the facts about it.
 */
#[TypeScript]
class AgentGeneralPage extends AgentShowPageLayout
{
    public const string ROUTE = 'agents.agent';

    #[Resolver(AgentRunFactsResolver::class)]
    public ClosureLazy|AgentRunFacts $facts;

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
