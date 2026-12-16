<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageComponentData;
use App\Http\Screens\Attributes\ChildAddress;
use App\Http\Screens\Data\ChildScreenTabData;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Layouts\ChatPageLayout;
use Domain\Chat\Http\Layouts\Concerns\HasConversation;
use Domain\Scripts\Http\Layouts\ScriptPanelPageLayout;
use Domain\Scripts\Http\Resolvers\ScriptChatIdResolver;
use Override;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A script with a chat about it beside its editor.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
#[ChildAddress('chat/{inbox}', 'scripts.chat.show')]
final class ScriptChatPage extends ScriptPanelPageLayout
{
    use HasConversation;

    /**
     * The route.
     */
    public const string ROUTE = '/scripts/{script}/chat/{inbox}';

    /**
     * The id of the chat, found only when the chat is about the script the address names.
     */
    #[Ulid]
    #[DataResolver(ScriptChatIdResolver::class)]
    public string $chatId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'chat';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function label(): string
    {
        return __('scripts.pages.chat.label');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function icon(): Icon
    {
        return Icon::Speech;
    }

    /**
     * The address that opens the newest chat about the script, or the box that starts one.
     */
    #[Override]
    public static function route(): string
    {
        return 'scripts.chat';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function position(): int
    {
        return 30;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function panelComponent(): PageComponentData
    {
        return PageComponentData::ofPage(ChatPageLayout::class, 'exports/ChatConversation');
    }

    /**
     * The conversation is itself the panel beside the script, so nothing opens beside it.
     *
     * @return list<ChildScreenTabData>
     */
    protected function panels(): array
    {
        return [];
    }
}
