<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageComponentData;
use App\Http\Screens\Attributes\Route;
use App\Http\Screens\Contracts\SharedTab;
use Domain\Chat\Data\ScriptChatStartData;
use Domain\Chat\Http\Resolvers\ScriptChatStartDataResolver;
use Domain\Scripts\Http\Layouts\ScriptPanelPageLayout;
use Domain\Scripts\ScriptsDomain;
use Override;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A script with the box beside its editor whose first message starts a chat about it.
 */
#[TypeScript]
#[RequiresOptionalDomain(ScriptsDomain::class)]
#[Route('/scripts/{script}/chat/start', 'scripts.chat.start')]
final class ScriptChatStartPage extends ScriptPanelPageLayout implements SharedTab
{
    public const string ROUTE = '/scripts/{script}/chat/start';

    /**
     * What the tab shows and where its first message goes.
     */
    #[DataResolver(ScriptChatStartDataResolver::class)]
    public ClosureLazy|ScriptChatStartData $start;

    #[Override]
    public static function key(): string
    {
        return 'chat';
    }

    #[Override]
    public static function label(): string
    {
        return __('chat.pages.script_start.label');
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
        return PageComponentData::ofPage(self::class, 'components/conversation/ScriptChatStart');
    }
}
