<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Http;

use App\Authorization\CommandRecords;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserPermissions;
use App\Engine\Actors\WorkerAccess;
use App\Engine\Bus\Command;
use App\Http\Contracts\PageCommandGuard;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Core\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use Domain\Core\Inboxes\Commands\ReadMessage\ReadMessageCommand;
use Domain\Core\Inboxes\Commands\ReadMessages\ReadMessagesCommand;
use Domain\Core\Inboxes\Models\Inbox;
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
    private const array OWN = [OpenInboxCommand::class, ReadMessageCommand::class, ReadMessagesCommand::class];

    public function __construct(
        private WorkerAccess $workers,
        private UserPermissions $permissions,
    ) {}

    /**
     * {@inheritDoc}
     *
     * A command with a policy of its own for the chat is left to that policy. Adding a member is also checked here, as
     * a policy decides about the chat alone and not about who is added.
     */
    #[Override]
    public function guards(string $command): bool
    {
        if ($command === AddInboxMemberCommand::class) {
            return true;
        }

        return CommandRecords::isNamedBy($command, Inbox::class)
            && ! CommandRecords::haveOwnPolicyFor($command, Inbox::class);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function allows(Command $command, Actor $user): bool
    {
        if ($this->permissions->coversAll($user)) {
            return true;
        }

        if (! $this->guards($command::class)) {
            return true;
        }

        if ($command instanceof AddInboxMemberCommand) {
            return $this->workers->isOpenTo($user, $command->memberId);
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
        if (in_array($command::class, self::OWN, true)) {
            return $inbox->hasMember($user);
        }

        return $inbox->mayWrite($user->actorId());
    }
}
