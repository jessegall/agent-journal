<?php

declare(strict_types=1);

namespace App\Messages\Commands\RequestMessageAttention;

use App\Actors\AttentionOrigin;
use App\Actors\Contracts\ActorAttention;
use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Models\Inbox;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Resolver\Attributes\Bind;

/**
 * Requests the reader's attention after the message reaches its stack.
 */
final readonly class RequestMessageAttentionHandler implements CommandHandler
{
    /**
     * @param  InboxResolver<Inbox>  $inbox
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind]
        private InboxResolver $inbox,

        // ----------[ Dependencies ]----------

        private ActorAttention $attention,

    ) {}

    public function handle(RequestMessageAttentionCommand $command): void
    {
        $message = $this->inbox->resolve()->getMessage($command->messageId);
        $origin = AttentionOrigin::message($message->id);

        $this->attention->request($command->agent, $origin);
    }
}
