<?php

declare(strict_types=1);

namespace App\Messages\Commands\AssignFirstReadWork;

use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Messages\Commands\GrantMessageWork\GrantMessageWorkCommand;
use App\Messages\Contracts\MessageReaderPolicy;
use App\Messages\Enums\ReaderAction;
use Generator;

/**
 * Asks the reader's profile what it does with a message it read: an observer takes no work, and any other reader
 * takes its part.
 */
#[Atomic]
final readonly class AssignFirstReadWorkHandler implements CommandHandler
{
    public function __construct(private MessageReaderPolicy $policy) {}

    /**
     * @return Generator<int, GrantMessageWorkCommand, mixed, null>
     */
    public function handle(AssignFirstReadWorkCommand $command): Generator
    {
        $action = $this->policy->actionFor($command->actor());

        if ($action === ReaderAction::Participate) {
            yield new GrantMessageWorkCommand($command->messageId);
        }

        return null;
    }
}
