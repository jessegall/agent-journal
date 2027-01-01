<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;
use Domain\Core\Inboxes\Contracts\AgentMessageGuard;

/**
 * Thrown when a change to an inbox is refused.
 */
final class InboxRefused extends DomainRefusal
{
    /**
     * The refusal for changing by hand a chat that an extension keeps out of the lists.
     */
    public static function kept(): self
    {
        return new self('inbox.kept', __('inboxes.inbox_refused.kept'));
    }

    /**
     * The refusal for an extension that changes a chat that is not its own.
     */
    public static function ofAnotherMaker(): self
    {
        return new self('inbox.of_another_maker', __('inboxes.inbox_refused.of_another_maker'));
    }

    /**
     * The refusal for opening words from outside in a chat the agent is no member of.
     */
    public static function closedOutsideWords(): self
    {
        return new self('inbox.closed_outside_words', __('core.mcp.closed_words'));
    }

    /**
     * The refusal of a guard of another domain, in its own words.
     */
    public static function heldBack(string $reason): self
    {
        return new self(AgentMessageGuard::REFUSAL, $reason);
    }

    /**
     * The refusal for adding an actor who is a member of the inbox already.
     */
    public static function alreadyMember(string $inboxId, string $actorId): self
    {
        return new self('inbox.already_member', __('inboxes.inbox_refused.already_member', [
            'actor_id' => $actorId,
            'inbox_id' => $inboxId,
        ]));
    }

    /**
     * The refusal for an actor who is not a member of the inbox.
     */
    public static function notMember(string $inboxId, string $actorId): self
    {
        return new self('inbox.not_member', __('inboxes.inbox_refused.not_member', [
            'actor_id' => $actorId,
            'inbox_id' => $inboxId,
        ]));
    }

    /**
     * The refusal for adding the journal, which writes in any inbox and is a member of none.
     */
    public static function journalIsNoMember(): self
    {
        return new self('inbox.journal_is_no_member', __('inboxes.inbox_refused.journal_is_no_member'));
    }

    /**
     * The refusal to share a file that is shared already.
     */
    public static function uploadShared(string $uploadId): self
    {
        return new self('inbox.upload_shared', __('inboxes.inbox_refused.upload_shared', ['upload_id' => $uploadId]));
    }

    /**
     * The refusal of a file whose name is that of a folder.
     */
    public static function folderName(string $name): self
    {
        return new self('inbox.upload_folder_name', __('inboxes.inbox_refused.upload_folder_name', ['name' => $name]));
    }

    /**
     * Refuses a message an actor sends to itself.
     */
    public static function messageToOneself(): self
    {
        return new self('inbox.message_to_oneself', __('inboxes.inbox_refused.message_to_oneself'));
    }

    /**
     * Refuses a recipient who cannot be reached.
     */
    public static function recipientUnavailable(string $recipientId): self
    {
        return new self('inbox.recipient_unavailable', __('inboxes.inbox_refused.recipient_unavailable', [
            'recipient_id' => $recipientId,
        ]));
    }

    /**
     * Refuses a message that is the tag that calls it important and nothing else.
     */
    public static function markWithoutWords(): self
    {
        return new self('inbox.mark_without_words', __('inboxes.inbox_refused.mark_without_words'));
    }

    /**
     * The refusal for someone of another journal in any inbox but the one shared with that journal.
     */
    public static function outsiderElsewhere(string $name): self
    {
        return new self('inbox.outsider_elsewhere', __('inboxes.inbox_refused.outsider_elsewhere', ['name' => $name]));
    }
}
