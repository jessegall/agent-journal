<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Drivers\Accounts\Events\AccountListEvent;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\ChildAddress;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use App\Http\Screens\Attributes\SharedTab;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\ChatStartData;
use Domain\Chat\Http\Layouts\ChatPageLayout;
use Domain\Profiles\ProfilesDomain;
use Domain\Scripts\Http\Layouts\ScriptPanelPageLayout;
use Domain\Scripts\Http\Requests\ScriptChatStartRequest;
use Domain\Scripts\Http\Resolvers\ScriptChatStartDataResolver;
use Inertia\LiveProp;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A script with the box beside its editor whose first message starts a chat about it.
 */
#[TypeScript]
#[SharedTab(ScriptChatPage::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
#[RequiresOptionalDomain(ProfilesDomain::class)]
#[ChildAddress('chat/start', 'scripts.chat.start')]
#[PanelComponent('exports/ChatStart', ChatPageLayout::class)]
#[PageRequest(ScriptChatStartRequest::class)]
final class ScriptChatStartPage extends ScriptPanelPageLayout
{
    public const string ROUTE = '/scripts/{script}/chat/start';

    /**
     * What the tab shows and where its first message goes.
     */
    #[DataResolver(ScriptChatStartDataResolver::class, reloadSignals: [AccountListEvent::class])]
    public LiveProp|ChatStartData $start;
}
