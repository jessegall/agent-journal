<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Layouts;

use App\Http\Screens\Attributes\ParentPage;
use App\Http\Screens\CardObject;
use Domain\Chat\Data\ChatPanelData;
use Domain\Chat\Http\Pages\ChatShowPage;
use Domain\Chat\Http\Requests\ChatRequest;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * A floating card of a chat, which a button in the bar of the chat opens over it. Any domain adds one by registering its
 * class, which extends this one, among its pages.
 */
#[ParentPage(ChatShowPage::class)]
abstract class ChatCard extends CardObject
{
    #[Hidden, FromContainer(ChatRequest::class)]
    public ChatRequest $chatRequest;

    /**
     * What the card keeps its choices under and shows while it is empty.
     */
    #[Computed]
    public ClosureLazy|ChatPanelData $panel {
        get => Lazy::closure(static fn (): ChatPanelData => ChatPanelData::ofPage(static::class));
    }
}
