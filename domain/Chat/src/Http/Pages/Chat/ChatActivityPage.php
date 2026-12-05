<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chat;

use App\Agents\Data\AgentToolCallsData;
use App\Http\Pages\Attributes\Resolver;
use Domain\Chat\Http\Layouts\Chat\ChatChildPageLayout;
use Domain\Chat\Http\Pages\Chat\Resolvers\AgentToolCallsResolver;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A chat with one of its agents' Activity open beside it, at its own address.
 */
#[TypeScript]
final class ChatActivityPage extends ChatChildPageLayout
{
    public const string ROUTE = 'chat.agent-activity';

    #[Resolver(AgentToolCallsResolver::class)]
    public AgentToolCallsData $activity;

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
