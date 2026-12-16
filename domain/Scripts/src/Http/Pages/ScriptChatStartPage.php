<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageComponentData;
use App\Http\Screens\Attributes\ChildAddress;
use App\Http\Screens\Contracts\SharedTab;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\ChatStartData;
use Domain\Chat\Http\Layouts\ChatPageLayout;
use Domain\Scripts\Http\Layouts\ScriptPanelPageLayout;
use Domain\Scripts\Http\Resolvers\ScriptChatStartDataResolver;
use Override;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A script with the box beside its editor whose first message starts a chat about it.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
#[ChildAddress('chat/start', 'scripts.chat.start')]
final class ScriptChatStartPage extends ScriptPanelPageLayout implements SharedTab
{
    /**
     * The route.
     */
    public const string ROUTE = '/scripts/{script}/chat/start';

    /**
     * What the tab shows and where its first message goes.
     */
    #[DataResolver(ScriptChatStartDataResolver::class)]
    public ClosureLazy|ChatStartData $start;

    #[Override]
    public static function key(): string
    {
        return 'chat';
    }

    #[Override]
    public static function label(): string
    {
        return __('scripts.pages.chat_start.label');
    }

    #[Override]
    public static function icon(): Icon
    {
        return Icon::Speech;
    }

    #[Override]
    public static function route(): string
    {
        return 'scripts.chat';
    }

    #[Override]
    public static function position(): int
    {
        return 30;
    }

    #[Override]
    public static function panelComponent(): PageComponentData
    {
        return PageComponentData::ofPage(ChatPageLayout::class, 'exports/ChatStart');
    }
}
