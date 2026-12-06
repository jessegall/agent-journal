<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\BindTaskCheck;

use App\Bus\Contracts\ResultReceiptGate;
use App\Processes\Dtos\PublishedResult;
use App\Processes\Enums\ResultOutcome;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Resolvers\TaskCheckResolver;

final readonly class BindTaskCheckHandler extends TaskCommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private TaskCheckResolver $check,

        // ----------[ Dependencies ]----------

        private ResultReceiptGate $receipts,

    ) {}

    public function handle(BindTaskCheckCommand $command): void
    {
        $receipt = $this->receipts->find($command->receiptId);
        $available = $receipt->filter(self::isAvailable(...));

        if ($available->isEmpty()) {
            return;
        }

        $result = $available->get();

        $found = $this->check->forProcessRun($result->runId)->optional()->resolve();

        if ($found->isEmpty()) {
            return;
        }

        $check = $found->get();

        $check->bind($result);
    }

    private static function isAvailable(PublishedResult $result): bool
    {
        return $result->outcome !== ResultOutcome::Unavailable;
    }
}
