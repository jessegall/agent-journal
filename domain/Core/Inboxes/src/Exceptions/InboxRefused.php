<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a change to an inbox is refused.
 */
final class InboxRefused extends DomainRefusal
{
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
     * The refusal to record that messages were shown to an actor in another actor's run.
     */
    public static function presentedToAnother(): self
    {
        return new self('inbox.presented_to_another', __('inboxes.inbox_refused.presented_to_another'));
    }

    /**
     * The refusal to share a file that is shared already.
     */
    public static function uploadShared(string $uploadId): self
    {
        return new self('inbox.upload_shared', __('inboxes.inbox_refused.upload_shared', ['upload_id' => $uploadId]));
    }
}
