<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Inboxes\Dtos\InboxMemberGroup;
use App\Inboxes\Models\Inbox;
use App\Resolvers\Inboxes\InboxResolver;
use App\Resolvers\Profiles\ScriptEditorBindingResolver;
use App\Support\Eloquent\JournalBuilder;
use PhpOption\Option;

/**
 * The two chat reads by a passed-in actor, the pair chat of members and the conversations of an actor, until resolvers
 * take values passed to them.
 */
final readonly class ChatCatalogue
{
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
     * Whether the inbox is a chat, not a script editor's inbox.
     */
    private static function isChat(Inbox $inbox): bool
    {
        return ! ScriptEditorBindingResolver::isEditorInbox($inbox->id)->resolve();
    }
}
