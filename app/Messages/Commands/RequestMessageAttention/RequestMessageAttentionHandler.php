<?php

declare(strict_types=1);

namespace App\Messages\Commands\RequestMessageAttention;

use App\Actors\AttentionOrigin;
use App\Actors\Concerns\RequestsTurns;
use App\Actors\Contracts\AgentTextRenderer;
use App\Agents\Contracts\EditorInboxReader;
use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Models\Inbox;
use App\Resolvers\Inboxes\InboxResolver;
use App\Sessions\Events\TurnWorkArrived;
use App\Support\Resolver\Attributes\Bind;
use Generator;

/**
 * Requests the reader's attention after the message reaches its stack.
 */
final readonly class RequestMessageAttentionHandler implements CommandHandler
{
    use RequestsTurns;

    /**
     * @param  InboxResolver<Inbox>  $inbox
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind]
        private InboxResolver $inbox,

        // ----------[ Dependencies ]----------

        private AgentTextRenderer $texts,
        private EditorInboxReader $editors,

    ) {}

    /**
     * @return Generator<int, TurnWorkArrived, mixed, void>
     */
    public function handle(RequestMessageAttentionCommand $command): Generator
    {
        $message = $this->inbox->resolve()->getMessage($command->messageId);
        $origin = AttentionOrigin::message($message->id);
        $work = $this->requestTurnOf($command->agent, $origin);

        if ($work->isDefined()) {
            yield $work->get();
        }
    }
}
