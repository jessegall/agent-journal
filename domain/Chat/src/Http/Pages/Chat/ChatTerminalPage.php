<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chat;

use App\Deprecated\Http\Attributes\DataResolver;
use Domain\Chat\Data\AgentTerminalData;
use Domain\Chat\Http\Layouts\Chat\ChatChildPageLayout;
use Domain\Chat\Http\Pages\Chat\Resolvers\AgentTerminalDataResolver;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A chat with one of its agents' Terminal open beside it, at its own address.
 *
 * @deprecated
 */
#[TypeScript]
final class ChatTerminalPage extends ChatChildPageLayout
{
    public const string ROUTE = 'chat.agent-terminal';

    #[DataResolver(AgentTerminalDataResolver::class)]
    public ClosureLazy|AgentTerminalData $terminal;

    public static function key(): string
    {
        return 'terminal';
    }

    public static function label(): string
    {
        return 'Terminal';
    }

    public static function route(): string
    {
        return self::ROUTE;
    }

    public static function position(): int
    {
        return 0;
    }

    protected static function panelComponentPath(): string
    {
        return 'components/terminal/AgentTerminalView';
    }
}
