<?php

declare(strict_types=1);

namespace App\Messages\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\TransactionAnswerListener;
use App\Messages\Commands\ClaimMessage\ClaimMessageCommand;
use App\Messages\Commands\HandleMessageRead\HandleMessageReadCommand;
use App\Messages\Contracts\MessageReaderPolicy;
use App\Messages\Enums\ReaderAction;
use App\Messages\Events\MessageRead;
use App\Messages\ReadActorCommands;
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
        $action = $this->policy->actionFor($read->reader);

        if ($action === ReaderAction::Observe) {
            return;
        }

        $this->commands->assertReader($read);

        yield $this->readCommand($action, $read);
    }

    private function readCommand(ReaderAction $action, MessageRead $read): ClaimMessageCommand|HandleMessageReadCommand
    {
        if ($action === ReaderAction::Claim) {
            return new ClaimMessageCommand($read->messageId);
        }

        return new HandleMessageReadCommand($read->messageId);
    }
}
