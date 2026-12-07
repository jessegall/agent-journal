<?php

declare(strict_types=1);

namespace App\Messages\Listeners;

use App\Access\Models\User;
use App\Actors\Enums\ActorAbility;
use App\Agents\Commands\RecordActivity\RecordActivityCommand;
use App\Agents\Enums\ActivityType;
use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\Events\Listener;
use App\Inboxes\Models\Inbox;
use App\Messages\Events\MessageSent;
use App\Resolvers\Inboxes\InboxResolver;

/**
 * Records an agent's message into an inbox a user is attached to as a post in the agent's activity, under the
 * inbox's label.
 */
final readonly class RecordAgentPost implements Listener
{
    public function __construct(

        private CommandBus $commands,

    ) {}

    public function handle(MessageSent $fact): void
    {
        if (! ActorAbility::WorksInSessions->isHeldBy($fact->sender)) {
            return;
        }

        $inbox = InboxResolver::option($fact->inboxId)->resolve()->filter(self::hasUser(...));

        if ($inbox->isEmpty()) {
            return;
        }

        $label = $inbox->get()->label;
        $this->commands->run(new RecordActivityCommand($fact->sender, ActivityType::Posted, $label));
    }

    private static function hasUser(Inbox $inbox): bool
    {
        return $inbox->activeActorsOfType(User::class) !== [];
    }
}
