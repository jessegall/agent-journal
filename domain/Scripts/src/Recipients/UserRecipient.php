<?php

declare(strict_types=1);

namespace Domain\Scripts\Recipients;

use App\Engine\Actors\Attributes\ActorKey;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Domains\Contracts\Journal;
use Domain\Scripts\Contracts\ScriptRecipient;
use Domain\Scripts\Contracts\UserNoticeSender;
use Domain\Scripts\Data\ScriptDeliveryData;
use Override;

/**
 * The users a script can run for. What a script sends one arrives in the ways the domains that are on bring it.
 */
#[ActorKey('User')]
final readonly class UserRecipient implements ScriptRecipient
{
    public function __construct(private Journal $journal, private UserReader $users) {}

    #[Override]
    public function includes(Actor $actor): bool
    {
        return $this->users->among([$actor->actorId()]) !== [];
    }

    #[Override]
    public function send(string $actorId, ScriptDeliveryData $delivery, string $text): void
    {
        $senders = $this->journal->extensions()->implementing(UserNoticeSender::class)->make();

        foreach ($senders as $sender) {
            $sender->send($actorId, $delivery->scriptName->get(), $text);
        }
    }
}
