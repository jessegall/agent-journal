<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\BindTaskCheck;

use App\Bus\Contracts\ResultReceipts;
use App\Processes\Enums\ResultOutcome;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Resolvers\TaskCheckResolver;

final readonly class BindTaskCheckHandler extends TaskCommandHandler
{
    public function __construct(private ResultReceipts $receipts) {}

    public function handle(BindTaskCheckCommand $command): void
    {
        $result = $this->receipts->find($command->receiptId)->getOrElse(null);

        if ($result === null || $result->outcome === ResultOutcome::Unavailable) {
            return;
        }

        $check = TaskCheckResolver::forProcessRun($result->runId)->optional()->resolve()->getOrElse(null);

        if ($check === null) {
            return;
        }

        $check->bind($result);
    }
}
