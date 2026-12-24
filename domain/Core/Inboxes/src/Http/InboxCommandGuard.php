<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Http;

use App\Authorization\CommandRecords;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\WorkerAccess;
use App\Engine\Bus\Command;
use App\Http\Contracts\PageCommandGuard;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Core\Inboxes\Commands\ChangeInboxAccess\ChangeInboxAccessCommand;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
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
     * The commands only the owner of the chat may run: deleting it, and changing its name and its members.
     */
    private const array OF_OWNER = [
        DeleteInboxCommand::class,
        RenameInboxCommand::class,
        AddInboxMemberCommand::class,
        RemoveInboxMemberCommand::class,
        ChangeInboxAccessCommand::class,
    ];

    public function __construct(private InboxPolicy $policy, private WorkerAccess $workers) {}

    /**
     * {@inheritDoc}
     *
     * A command with a policy of its own for the chat, such as one a reader may run, is left to that policy.
     */
    #[Override]
    public function guards(string $command): bool
    {
        return CommandRecords::isNamedBy($command, Inbox::class)
            && ! CommandRecords::haveOwnPolicyFor($command, Inbox::class);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function allows(Command $command, Actor $user): bool
    {
        if (! $this->guards($command::class)) {
            return true;
        }

        $inboxIds = CommandRecords::idsIn($command)[Inbox::class] ?? [];
        $inboxes = Inbox::query()->findMany($inboxIds);

        return $inboxes->count() === count($inboxIds)
            && $inboxes->every($this->mayRunOn(?, $command, $user));
    }

    /**
     * Whether the user may run the command on the inbox.
     */
    private function mayRunOn(Inbox $inbox, Command $command, Actor $user): bool
    {
        $isLeaving = $command instanceof RemoveInboxMemberCommand && $command->memberId === $user->actorId();

        return match (true) {
            $command instanceof AddInboxMemberCommand => $this->policy->update($user, $inbox)
                && $this->workers->isOpenTo($user, $command->memberId),
            $isLeaving, in_array($command::class, self::OWN, true) => $inbox->hasMember($user),
            in_array($command::class, self::OF_OWNER, true) => $this->policy->update($user, $inbox),
            default => $inbox->mayWrite($user->actorId()),
        };
    }
}
