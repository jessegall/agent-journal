<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Layouts\Chat;

use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\Pages\ChildPages\Contracts\ChildPage;
use App\Deprecated\Http\Pages\ListPage\Data\PageComponentData;
use Domain\Chat\Data\ChatPageTargetData;
use Domain\Chat\Data\ChatPanelData;
use Domain\Chat\Http\Pages\Chat\ChatPage;
use Domain\Chat\Http\Pages\Chat\Resolvers\ChatPageTargetDataResolver;
use Domain\Chat\Http\Requests\ChatAgentPageRequest;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * A page of one of the chat's agents opened beside the chat at its own address, such as its terminal. Any domain or
 * plugin adds one with ChatPage::registerChild().
 *
 * @deprecated
 */
abstract class ChatChildPageLayout extends ChatPage implements ChildPage
{
    #[DataResolver(ChatPageTargetDataResolver::class)]
    public ClosureLazy|ChatPageTargetData $target;

    #[Hidden, FromContainer(ChatAgentPageRequest::class)]
    public ChatAgentPageRequest $request;

    /**
     * The panel the page opens next to the chat.
     */
    #[Computed]
    public ClosureLazy|ChatPanelData|null $panel {
        get => Lazy::closure($this->chatPanel(...));
    }

    /**
     * The path of the component that draws the page's panel, from the Chat domain's resources/js folder.
     */
    abstract protected static function panelComponentPath(): string;

    public static function countFor(string $targetId): Optional
    {
        return Optional::create();
    }

    private function chatPanel(): ChatPanelData
    {
        $component = new PageComponentData('Chat', static::panelComponentPath());

        return new ChatPanelData(static::key(), $this->request->targetId(), static::label(), $component);
    }
}
