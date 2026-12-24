<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Http\Contracts\PageCommandGuard;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Core\Inboxes\Commands\ChangeInboxAccess\ChangeInboxAccessCommand;
use Domain\Core\Inboxes\Commands\HideInbox\HideInboxCommand;
use Domain\Core\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use Domain\Core\Inboxes\Commands\ReadMessage\ReadMessageCommand;
use Domain\Core\Inboxes\Commands\ReadMessages\ReadMessagesCommand;
use Domain\Core\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Domain\Core\Inboxes\Commands\RenameInbox\RenameInboxCommand;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Policies\InboxPolicy;
use Override;

/**
 * Lets a user change an inbox only when they take part in it. One who reads along changes their own tab of it alone, and
 * may leave.
 */
final readonly class InboxCommandGuard implements PageCommandGuard
{
    /**
     * The commands that change nothing for the other members.
     */
    private const array OWN = [
        HideInboxCommand::class,
        OpenInboxCommand::class,
        ReadMessageCommand::class,
        ReadMessagesCommand::class,
    ];

    /**
     * The commands that change the chat's own settings, which only its owner may.
     */
    private const array SETTINGS = [
        RenameInboxCommand::class,
        AddInboxMemberCommand::class,
        RemoveInboxMemberCommand::class,
        ChangeInboxAccessCommand::class,
    ];

    public function __construct(private InboxPolicy $policy) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function guards(string $command): bool
    {
        return property_exists($command, 'inboxId');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function allows(Command $command, Actor $user): bool
    {
        $inboxId = get_object_vars($command)['inboxId'] ?? null;

        if (! is_string($inboxId)) {
            return true;
        }

        $isLeaving = $command instanceof RemoveInboxMemberCommand && $command->memberId === $user->actorId();

        foreach (Inbox::findById($inboxId) as $inbox) {
            if ($isLeaving || in_array($command::class, self::OWN, true)) {
                return $inbox->hasMember($user);
            }

            if (in_array($command::class, self::SETTINGS, true)) {
                return $this->policy->update($user, $inbox);
            }

            return $inbox->mayWrite($user->actorId());
        }

        return false;
    }
}
