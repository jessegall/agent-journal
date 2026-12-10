<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Agents\Models\Agent;
use App\Deprecated\States\Exceptions\StackTargetRefused;
use Domain\Chat\Data\AgentOptionData;
use Domain\Chat\Dtos\Support\AttachedChatSelection;
use Domain\Chat\Dtos\Support\ChatAgent;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Http\Requests\ChatScrollRequest;
use Domain\Chat\Models\Chat;
use Domain\Chat\Support\ChatAgentCatalogue;
use Domain\Chat\Support\Exceptions\PrivateRecordMissing;
use Illuminate\Container\Attributes\Scoped;
use PhpOption\Option;

/**
 * The chat a page's address names, or the chat bound to the script editor of the profile it names, once the viewer is
 * admitted to it, and the one agent the chat is with.
 *
 * @deprecated
 */
#[Scoped]
final readonly class SelectedChat
{
    public function __construct(
        private ChatRequest $request,
        private ChatScrollRequest $scroll,
        private ScriptEditorChat $editor,
        private CurrentActor $actors,
        private ChatAgentCatalogue $agents,
        private AgentList $listing,
    ) {}

    /**
     * The named chat; a chat the viewer is not attached to is refused as missing, and none is named on the chats index.
     *
     * @return Option<Chat>
     */
    public function chat(): Option
    {
        return $this->inboxId()->map($this->attachedChat(...));
    }

    /**
     * The chat's only agent when the viewer may see it; none for a chat of several agents or of none.
     *
     * @throws PrivateRecordMissing
     */
    public function agentIn(Chat $chat): ChatAgent|null
    {
        $members = $chat->activeActorsOfType(Agent::class);

        if (count($members) !== 1) {
            return null;
        }

        return $this->visibleOrPrivate($members[0]);
    }

    /**
     * The chat's agents as the chat bar lists them.
     *
     * @return list<AgentOptionData>
     */
    public function optionsIn(Chat $chat): array
    {
        $members = $chat->activeActorsOfType(Agent::class);

        return $this->listing->selected(array_map(fn (ActorReference $member) => $member->id, $members));
    }

    /**
     * The inbox the address names; else the one the viewer's script editor of the profile it names is bound to.
     *
     * @return Option<string>
     */
    private function inboxId(): Option
    {
        $routed = $this->request->selectedInbox();
        $profile = $this->scroll->editorKey();

        if ($routed->isDefined() || $profile === null) {
            return $routed;
        }

        return Option::fromValue($this->editor->currentBinding($profile)?->inboxId);
    }

    private function attachedChat(string $inboxId): Chat
    {
        $selection = new AttachedChatSelection($this->actors->actor(), $inboxId);

        return AttachedChatResolver::of($selection)->resolve();
    }

    /**
     * The chosen agent when the reader sees it; one it may not see answers as a missing record does, with no title.
     *
     * @throws PrivateRecordMissing
     */
    private function visibleOrPrivate(ActorReference $member): ChatAgent
    {
        try {
            return $this->agents->visibleAgent($member->id);
        } catch (StackTargetRefused $refused) {
            throw PrivateRecordMissing::forReader($refused);
        }
    }
}
