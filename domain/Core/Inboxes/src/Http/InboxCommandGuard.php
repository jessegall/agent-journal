<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Http\Contracts\PageCommandGuard;
use Domain\Core\Inboxes\Commands\HideInbox\HideInboxCommand;
use Domain\Core\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use Domain\Core\Inboxes\Commands\ReadMessage\ReadMessageCommand;
use Domain\Core\Inboxes\Commands\ReadMessages\ReadMessagesCommand;
use Domain\Core\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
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

    public function __construct(private InboxesApi $inboxes) {}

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

        if ($isLeaving || in_array($command::class, self::OWN, true)) {
            return in_array($user->actorId(), $this->inboxes->memberActorIds($inboxId), true);
        }

        return $this->inboxes->mayWrite($inboxId, $user->actorId());
    }
}
