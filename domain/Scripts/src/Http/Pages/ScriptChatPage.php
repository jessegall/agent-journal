<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\ChildAddress;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Layouts\ChatPageLayout;
use Domain\Chat\Http\Layouts\Concerns\HasConversation;
use Domain\Profiles\ProfilesDomain;
use Domain\Scripts\Http\Layouts\ScriptPanelPageLayout;
use Domain\Scripts\Http\Requests\ScriptChatShowRequest;
use Domain\Scripts\Http\Resolvers\ScriptChatIdResolver;
use Inertia\AlwaysProp;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A script with a chat about it beside its editor.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
#[RequiresOptionalDomain(ProfilesDomain::class)]
#[ChildAddress('chat/{inbox}', 'scripts.chat.show')]
#[PanelComponent('exports/ChatConversation', ChatPageLayout::class)]
#[ChildScreen('chat', 'scripts.chat', 'scripts.pages.chat.label', Icon::Speech, 30)]
#[PageRequest(ScriptChatShowRequest::class)]
final class ScriptChatPage extends ScriptPanelPageLayout
{
    use HasConversation;

    public const string ROUTE = '/scripts/{script}/chat/{inbox}';

    /**
     * The id of the chat, found only when the chat is about the script the address names; read at every reload too, so none
     * gives a chat about another script.
     */
    #[DataResolver(ScriptChatIdResolver::class)]
    public AlwaysProp|string $chatId;
}
