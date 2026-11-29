<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\TransactionAnswerListener;
use App\Events\Messages\MessageRead;
use App\Messages\Commands\ClaimMessage\ClaimMessageCommand;
use App\Messages\Commands\HandleMessageRead\HandleMessageReadCommand;
use App\Messages\Contracts\MessageReaderPolicy;
use App\Messages\Enums\ReaderAction;
use App\Messages\ReadActorCommands;
use App\Models\Messages\Message;
use Generator;

/**
 * A reader's first read decides its work, in the read's own transaction: its profile's action observes, claims the
 * message or takes part beside other readers, as the reader itself. A lost race grants nothing and keeps the read.
 */
#[InCommandTransaction]
final readonly class AssignReadMessageWork implements TransactionAnswerListener
{
    public function __construct(private MessageReaderPolicy $policy, private ReadActorCommands $commands) {}

    /**
     * @return Generator<int, ClaimMessageCommand|HandleMessageReadCommand, bool, void>
     */
    public function handle(MessageRead $read): Generator
    {
        $message = Message::query()->findOrFail($read->messageId);
        $action = $this->policy->actionFor($read->reader, $message);

        if ($action === ReaderAction::Observe) {
            return;
        }

        $this->commands->assertReader($read);

        yield $action === ReaderAction::Claim
            ? new ClaimMessageCommand($read->messageId)
            : new HandleMessageReadCommand($read->messageId);
    }
}
