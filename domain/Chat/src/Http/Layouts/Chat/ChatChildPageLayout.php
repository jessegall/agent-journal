<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Layouts\Chat;

use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ChildPages\Contracts\ChildPage;
use App\Http\Pages\ListPage\Data\PageComponentData;
use Domain\Chat\Data\ChatPageTargetData;
use Domain\Chat\Data\ChatPanelData;
use Domain\Chat\Http\Pages\Chat\ChatPage;
use Domain\Chat\Http\Pages\Chat\Resolvers\ChatPageTargetResolver;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Optional;

/**
 * A page of one of the chat's agents opened beside the chat at its own address, such as its terminal. Any domain or
 * plugin adds one with ChatPage::registerChild().
 */
abstract class ChatChildPageLayout extends ChatPage implements ChildPage
{
    #[Resolver(ChatPageTargetResolver::class)]
    public ChatPageTargetData $target;

    /**
     * The panel the page opens next to the chat.
     */
    #[Computed]
    public ChatPanelData $panel {
        get => $this->panel ??= $this->chatPanel();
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

        return new ChatPanelData(static::key(), $this->target->id, static::label(), $component);
    }
}
