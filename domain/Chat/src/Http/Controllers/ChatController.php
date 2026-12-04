<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Accounts\AccountList;
use App\Http\Attributes\Live;
use App\Http\Contracts\LivePageProps;
use App\Http\Pages\Projects\ProjectDialogProps;
use Closure;
use Domain\Chat\Data\AgentProjectsData;
use Domain\Chat\Data\ChatWindowData;
use Domain\Chat\Http\Pages\NewChat\NewChatPage;
use Domain\Chat\Http\Requests\ConversationRequest;
use Domain\Chat\Support\AgentProjectsReader;
use Domain\Chat\Support\ChatDirectory;
use Domain\Chat\Support\ChatReader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Inertia\LiveProp;
use Inertia\Response;
use Inertia\ResponseFactory;

/**
 * The chat pages, addressed by inbox: the chat home opens the newest chat, or with none the start of a new one; a chat
 * shows the inbox its address names; New chat is a page of its own. Each chat prop is live on the agents' activity, so
 * a new message or a lost connection reads it again.
 */
final readonly class ChatController
{
    public const string PAGE = 'chat/Chat';

    public const string NEW_CHAT_PAGE = 'chat/NewChat';

    public function __construct(
        private ResponseFactory $inertia,
        private LivePageProps $live,
        private ChatReader $reader,
        private AgentProjectsReader $agentProjects,
    ) {}

    public function home(
        ConversationRequest $request,
        ChatDirectory $chats,
        Redirector $redirect,
    ): Response|RedirectResponse {
        $newest = $chats->joined()->reorder()->newestFirst()->first();

        if ($newest !== null) {
            return $redirect->route('chat.conversation', ['conversation' => $newest->id]);
        }

        return $this->render(self::PAGE, $request);
    }

    public function newChat(ConversationRequest $request, ProjectDialogProps $dialog, AccountList $accounts): Response
    {
        $props = $this->live->page(NewChatPage::from(), ['projectChoices']);
        // The add-account dialog's form, read only when the owner opens it from the account row.
        $addAccountForm = $this->inertia->optional($accounts->addForm(...));

        return $this->inertia->render(self::NEW_CHAT_PAGE, $props)
            ->with($dialog->onRequest())
            ->with('addAccountForm', $addAccountForm)
            ->with('chat', $this->chat($request))
            ->with('title', 'New chat');
    }

    public function conversation(ConversationRequest $request): Response
    {
        return $this->render(self::PAGE, $request);
    }

    private function render(string $page, ConversationRequest $request): Response
    {
        $chat = $this->chat($request);
        $projects = $this->inertia->optional(fn () => $this->projectsOf($request));

        return $this->inertia->render($page, ['chat' => $chat, 'title' => 'Chat', 'agentProjects' => $projects]);
    }

    private function projectsOf(ConversationRequest $request): AgentProjectsData|null
    {
        $agentId = $request->projectAgent();

        if ($agentId === null) {
            return null;
        }

        return $this->agentProjects->read($agentId);
    }

    /**
     * The chat prop, read again whenever the agents' activity changes.
     */
    private function chat(ConversationRequest $request): LiveProp|Closure
    {
        return $this->live->value(
            fn () => $this->reader->fill($request, ChatWindowData::build())->finish(),
            new Live(Live::AGENT_ACTIVITY),
        );
    }
}
