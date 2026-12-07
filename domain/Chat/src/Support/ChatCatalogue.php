<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Models\Agent;
use App\Inboxes\Contracts\InboxEligibility;
use App\Inboxes\Dtos\InboxMemberGroup;
use App\Inboxes\Models\Inbox;
use App\Messages\Enums\InboxPermission;
use App\Messages\Exceptions\InboxUnavailable;
use App\Resolvers\Inboxes\InboxResolver;
use App\Resolvers\Profiles\ScriptEditorBindingResolver;
use App\Support\Eloquent\JournalBuilder;
use Domain\Chat\Exceptions\ChatUnavailable;
use Illuminate\Database\Eloquent\Builder;
use PhpOption\None;
use PhpOption\Option;

/**
 * The chats as the chat domain shows them: Core inboxes between their members, the ones the current actor is attached
 * to, and what it may do there. It never opens a chat; StartChatCommand does.
 */
final readonly class ChatCatalogue
{
    /**
     * The most chats one agent's activity is shown in.
     */
    public function __construct(
        private CurrentActor $actors,
        private InboxEligibility $eligibility,
    ) {}

    /**
     * The chat of exactly these members when one was opened; none before.
     *
     * @param  list<ActorReference>  $members
     * @return Option<Inbox>
     */
    public function existingOf(array $members): Option
    {
        $inbox = InboxResolver::addressedTo(InboxMemberGroup::of($members))->optional()->resolve();

        return $inbox->filter(self::isChat(...));
    }

    /**
     * The chat the current actor is attached to by its inbox id.
     *
     * @throws ChatUnavailable
     */
    public function attached(string $inboxId): Inbox
    {
        $notAttached = ChatUnavailable::notAttached($inboxId);

        return $this->attachedInbox($inboxId)->getOrThrow($notAttached);
    }

    /**
     * Whether the current actor is attached to the chat of this inbox id.
     */
    public function isAttached(string $inboxId): bool
    {
        return $this->attachedInbox($inboxId)->isDefined();
    }

    /**
     * Refuses a viewer who is not attached to the chat or may not manage its members.
     *
     * @throws InboxUnavailable
     */
    public function assertEdits(string $inboxId): void
    {
        if (ScriptEditorBindingResolver::isEditorInbox($inboxId)->resolve()) {
            throw ChatUnavailable::notAttached($inboxId);
        }

        $viewer = $this->actors->actor();
        $isMember = InboxResolver::one($inboxId)->resolve()->hasActiveMember($viewer);

        if (! $isMember || ! $this->eligibility->holds($viewer, InboxPermission::EditMembers)) {
            throw InboxUnavailable::forId($inboxId);
        }
    }

    public function assertEditorAccess(string $inbox, string $position): void
    {
        $viewer = $this->actors->actor();

        if (! ScriptEditorBindingResolver::hasCurrentInbox($position, $viewer->id, $inbox)->resolve()
            || ! InboxResolver::one($inbox)->resolve()->hasActiveMember($viewer)) {
            throw ChatUnavailable::notAttached($inbox);
        }
    }

    public function lockForEdit(string $inboxId): Inbox
    {
        $this->assertEdits($inboxId);

        return self::conversations()->whereKey($inboxId)->locked()->firstOr(
            fn () => throw ChatUnavailable::notAttached($inboxId),
        );
    }

    /**
     * Refuses a viewer who may not open chats.
     *
     * @throws ChatUnavailable
     */
    public function assertCanCreate(): void
    {
        if (! $this->canCreate()) {
            throw ChatUnavailable::none();
        }
    }

    /**
     * Whether the viewer may open chats.
     */
    public function canCreate(): bool
    {
        return $this->eligibility->holds($this->actors->actor(), InboxPermission::OpenInboxes);
    }

    /**
     * The chats the current actor is attached to now.
     *
     * @return Builder<Inbox>
     */
    public function joined(): Builder
    {
        return self::conversations()
            ->attachedTo($this->actors->actor())
            ->oldestFirst();
    }

    /**
     * Inboxes available in the conversation list. Actors name the inboxes they keep for their own mail.
     *
     * @return JournalBuilder<Inbox>
     */
    public static function conversations(): JournalBuilder
    {
        $agentInboxes = Agent::query()->defaultInboxIds();
        $userInboxes = User::query()->defaultInboxIds();

        return Inbox::query()->active()->unnamed()->withoutIds(ScriptEditorBindingResolver::inboxIds()->resolve())
            ->withoutIds($agentInboxes)->withoutIds($userInboxes);
    }

    /**
     * @return Option<Inbox>
     */
    private function attachedInbox(string $inboxId): Option
    {
        if (ScriptEditorBindingResolver::isEditorInbox($inboxId)->resolve()) {
            return None::create();
        }

        $inbox = InboxResolver::notRemovingWithId($inboxId)->optional()->resolve();

        return $inbox->filter($this->isAttachedToCaller(...));
    }

    /**
     * Whether the inbox is a chat, not a script editor's inbox.
     */
    private static function isChat(Inbox $inbox): bool
    {
        return ! ScriptEditorBindingResolver::isEditorInbox($inbox->id)->resolve();
    }

    private function isAttachedToCaller(Inbox $inbox): bool
    {
        return $inbox->hasActiveMember($this->actors->actor());
    }
}
