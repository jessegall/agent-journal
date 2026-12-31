<?php

declare(strict_types=1);

namespace Domain\TestExtension\Http\Pages;

use App\Http\AppContext\BreadcrumbData;
use App\Http\Attributes\Dialog;
use App\Http\Pages\PageObject;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use App\Http\Screens\Contracts\Screen;
use Domain\Chat\Contracts\ChatConversations;
use Domain\Chat\Http\Conversation;
use Domain\Chat\Http\Dialogs\MarkDialog;
use Domain\Chat\Http\Layouts\Concerns\HasConversation;
use Domain\TestExtension\Http\Requests\NotesChatRequest;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The conversation of one chat on a page of the extension; not found for a viewer who may not see the chat.
 */
#[TypeScript]
#[Dialog(MarkDialog::class)]
#[PageRequest(NotesChatRequest::class)]
#[Route('/test-notes/chats/{chat}', 'test-notes.chat')]
final class NotesChatPage extends PageObject implements Screen
{
    use HasConversation;

    #[Hidden, FromContainer(NotesChatRequest::class)]
    public NotesChatRequest $request;

    #[Hidden, FromContainer(ChatConversations::class)]
    public ChatConversations $conversations;

    /**
     * The title, for the bar at the top and the tab of the browser.
     */
    #[Computed]
    public ClosureLazy|string $title {
        get => Lazy::closure(fn (): string => $this->title());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('test_extension.chat.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function component(): string
    {
        return 'test-notes/Chat';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepsAbove(): array
    {
        return [BreadcrumbData::to(__('test_extension.title'), route('test-notes.index'))];
    }

    /**
     * The conversation of the chat the address names, in place of the one the page would have by itself.
     */
    protected function conversationShown(): Conversation
    {
        return $this->conversations->of($this->request->chatId());
    }
}
