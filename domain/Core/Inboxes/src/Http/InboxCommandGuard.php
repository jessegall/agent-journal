<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Http\Contracts\PageCommandGuard;
use Domain\Core\Inboxes\Commands\AddInboxFavorite\AddInboxFavoriteCommand;
use Domain\Core\Inboxes\Commands\HideInbox\HideInboxCommand;
use Domain\Core\Inboxes\Commands\MoveInboxMember\MoveInboxMemberCommand;
use Domain\Core\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use Domain\Core\Inboxes\Commands\PinInboxMember\PinInboxMemberCommand;
use Domain\Core\Inboxes\Commands\ReadMessage\ReadMessageCommand;
use Domain\Core\Inboxes\Commands\ReadMessages\ReadMessagesCommand;
use Domain\Core\Inboxes\Commands\RemoveInboxFavorite\RemoveInboxFavoriteCommand;
use Domain\Core\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Domain\Core\Inboxes\Commands\UnpinInboxMember\UnpinInboxMemberCommand;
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
        AddInboxFavoriteCommand::class,
        HideInboxCommand::class,
        MoveInboxMemberCommand::class,
        OpenInboxCommand::class,
        PinInboxMemberCommand::class,
        ReadMessageCommand::class,
        ReadMessagesCommand::class,
        RemoveInboxFavoriteCommand::class,
        UnpinInboxMemberCommand::class,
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
