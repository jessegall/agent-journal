<?php

declare(strict_types=1);

namespace App\Messages\Enums;

/**
 * What a user may do with inboxes: open them, change who is in them, and be invited. Only the owner changes who is in
 * them.
 */
enum InboxPermission: string
{
    case OpenInboxes = 'open_inboxes';
    case ManageMembers = 'manage_members';
    case ReceiveInvitations = 'receive_invitations';

    /**
     * Whether an enabled account other than the owner's holds this permission.
     */
    public function isHeldByMembers(): bool
    {
        return $this !== self::ManageMembers;
    }
}
