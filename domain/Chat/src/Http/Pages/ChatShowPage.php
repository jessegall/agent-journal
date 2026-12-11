<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Http\Attributes\DataResolver;
use App\Http\Layouts\Concerns\SelectsRecord;
use Domain\Chat\Data\ChatEntryData;
use Domain\Chat\Events\ChatEvent;
use Domain\Chat\Http\Layouts\ChatsPageLayout;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Http\Resolvers\ChatEntriesDataResolver;
use Domain\Inboxes\Events\InboxEvent;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat beside the list: its messages and marks in the order they happened. Opening it changes nothing.
 */
#[TypeScript]
final class ChatShowPage extends ChatsPageLayout
{
    use SelectsRecord;

    /**
     * The texts of the box a message is written in.
     */
    private const array COMPOSER = [
        'placeholder' => 'Write a message',
        'send' => 'Send',
    ];

    #[Hidden, FromContainer(ChatRequest::class)]
    public ChatRequest $request;

    /**
     * @var list<ChatEntryData>
     */
    #[DataResolver(ChatEntriesDataResolver::class, invalidatedBy: [InboxEvent::class, ChatEvent::class])]
    #[DataCollectionOf(ChatEntryData::class)]
    public LiveProp|array $entries;

    /**
     * @var array{placeholder: string, send: string}
     */
    public ClosureLazy|array $composer = self::COMPOSER;
}
