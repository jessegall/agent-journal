<?php

declare(strict_types=1);

namespace App\Asks\Commands\CancelAsk;

use App\Asks\AskReader;
use App\Asks\Exceptions\AskRefused;
use App\Assignments\Contracts\JournalAssignmentWriter;
use App\Bus\Contracts\CommandHandler;
use App\Values\AskReference;

final readonly class CancelAskHandler implements CommandHandler
{
    public function __construct(
        private AskReader $asks,
        private JournalAssignmentWriter $assignments,
    ) {}

    public function handle(CancelAskCommand $command): AskReference
    {
        $ask = $this->asks->lock($command->ask);
        $actor = $command->dispatchedBy();

        if (! $ask->open || ! $ask->actor()->isSameAs($actor)) {
            throw AskRefused::cannotCancel();
        }

        $this->assignments->releaseForJournal($ask->assignmentIdentity());
        $ask->close();

        return $command->ask;
    }
}
