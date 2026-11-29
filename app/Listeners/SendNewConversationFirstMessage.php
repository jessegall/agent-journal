<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Agents\Commands\RecordFirstMessageFailure\RecordFirstMessageFailureCommand;
use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\CommandRefusal;
use App\Bus\Contracts\RequestKey;
use App\Contracts\Events\Listener;
use App\Events\Agents\NewConversationOpened;
use App\Messages\Commands\SendMessage\SendMessageCommand;

/**
 * Once a new conversation commits, sends the first message the user wrote in the dialog that starts a new agent, as
 * their own, once; a delivery that is refused is kept with why, and its one retry goes out under the same key, so it
 * is never sent twice.
 */
final readonly class SendNewConversationFirstMessage implements Listener
{
    public function __construct(private CommandBus $commands, private RequestKey $keys) {}

    public function handle(NewConversationOpened $event): void
    {
        $this->deliver($event->agentId, $event->inboxId, $event->firstMessage);
    }

    /**
     * Sends the first message under the agent's one key part; a refusal is kept with why for the one retry.
     */
    public function deliver(string $agentId, string $inboxId, string $firstMessage): void
    {
        try {
            $this->keys->forPart(
                self::keyPartOf($agentId),
                fn () => $this->commands->run(new SendMessageCommand($inboxId, $firstMessage)),
            );
        } catch (CommandRefusal $refusal) {
            $this->commands->run(
                new RecordFirstMessageFailureCommand($agentId, $inboxId, $firstMessage, $refusal->getMessage()),
            );
        }
    }

    /**
     * The one request key part a new conversation's first message is sent under, its retry included.
     */
    public static function keyPartOf(string $agentId): string
    {
        return "new-conversation-first-message-{$agentId}";
    }
}
