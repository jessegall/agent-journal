<?php

declare(strict_types=1);

namespace App\Messages\Commands\AssignFirstReadWork;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Messages\Commands\ClaimMessage\ClaimMessageCommand;
use App\Messages\Commands\HandleMessageRead\HandleMessageReadCommand;
use App\Messages\Contracts\MessageReaderPolicy;
use App\Messages\Enums\ReaderAction;
use Generator;

/**
 * Asks the reader's profile what it does with a message it read: an observer takes no work, a claimer claims the
 * message, and any other reader takes its part; a claim lost to another reader keeps the read.
 */
#[AtomicChildren('The first read and the work it gives commit together.')]
final readonly class AssignFirstReadWorkHandler implements CommandHandler
{
    public function __construct(private MessageReaderPolicy $policy) {}

    /**
     * @return Generator<int, ClaimMessageCommand|HandleMessageReadCommand, mixed, null>
     */
    public function handle(AssignFirstReadWorkCommand $command): Generator
    {
        $action = $this->policy->actionFor($command->dispatchedBy());

        if ($action === ReaderAction::Claim) {
            yield new ClaimMessageCommand($command->messageId);
        }

        if ($action === ReaderAction::Participate) {
            yield new HandleMessageReadCommand($command->messageId);
        }

        return null;
    }
}
