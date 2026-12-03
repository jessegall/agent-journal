<?php

declare(strict_types=1);

namespace App\Problems\Listeners;

use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\Events\Listener;
use App\Bus\Contracts\RequestKey;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Problems\Commands\LinkProblemHandoffMessage\LinkProblemHandoffMessageCommand;
use App\Problems\Events\ProblemHandoffAccepted;

/**
 * Once a handoff commits, sends its one message in the conversation, under a key of the handoff's request so a retry sends it
 * once, and links the problem to that message.
 */
final readonly class SendProblemHandoff implements Listener
{
    public function __construct(private CommandBus $commands, private RequestKey $keys) {}

    public function handle(ProblemHandoffAccepted $event): void
    {
        $messageId = $this->keys->forPart(
            "problem-handoff-{$event->problemId}",
            fn () => $this->commands->run(new SendMessageCommand($event->inboxId, $event->text)),
        );

        $this->keys->forPart(
            "problem-handoff-link-{$event->problemId}",
            fn () => $this->commands->run(new LinkProblemHandoffMessageCommand($event->problemId, $messageId)),
        );
    }
}
