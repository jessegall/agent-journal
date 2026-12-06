<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chat;

use App\Http\LiveEvents;
use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ChildPages\Contracts\ChildPageProvider;
use App\Http\Pages\ChildPages\ProvidesChildPages;
use App\Http\Pages\PageObject;
use Domain\Chat\Data\ChatPanelData;
use Domain\Chat\Data\ChatWindowData;
use Domain\Chat\Data\ScriptEditorChatData;
use Domain\Chat\Data\SubagentsData;
use Domain\Chat\Http\Pages\Chat\Resolvers\ChatSubagentsResolver;
use Domain\Chat\Http\Pages\Chat\Resolvers\ChatWindowResolver;
use Inertia\LiveProp;
use Inertia\OptionalProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\Optional as TypeScriptOptional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A chat: the chat window of the inbox its address names, kept current on the agents' activity.
 */
#[TypeScript]
class ChatPage extends PageObject implements ChildPageProvider
{
    use HasChatScroll;
    use ProvidesChildPages;

    public const string COMPONENT = 'chat/Chat';

    public const string ROUTE = 'chat.show';

    #[Computed]
    public ClosureLazy|ChatPanelData|null $panel {
        get => Lazy::closure(fn () => null);
    }

    #[Computed, TypeScriptOptional]
    public OptionalProp|ScriptEditorChatData|null $scriptEditorChat {
        get => $this->scroll->editorPanel();
    }

    public function __construct(
        #[Resolver(ChatWindowResolver::class, live: LiveEvents::AGENT_ACTIVITY)]
        public readonly LiveProp|ChatWindowData $chat,
        #[Resolver(ChatSubagentsResolver::class, live: LiveEvents::AGENT_ACTIVITY)]
        public readonly LiveProp|SubagentsData $subagents,
    ) {}

    public function component(): string
    {
        return self::COMPONENT;
    }

    /** @return array<string, mixed> */
    public function with(): array
    {
        $pageProperties = parent::with();
        $scrollProperties = $this->scroll->properties();

        return [...$pageProperties, ...$scrollProperties];
    }

    protected function tabTitle(): string
    {
        return 'Chat';
    }
}
