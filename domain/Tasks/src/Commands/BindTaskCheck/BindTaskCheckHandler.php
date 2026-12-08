<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\BindTaskCheck;

use App\Bus\Contracts\ResultReceiptGate;
use App\Processes\Dtos\PublishedResult;
use App\Processes\Enums\ResultOutcome;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Tasks\Commands\BindTaskCheck\Support\TaskForResult;
use Domain\Tasks\Commands\Support\TaskCommandHandler;

final readonly class BindTaskCheckHandler extends TaskCommandHandler
{
    public function __construct(private ResultReceiptGate $receipts) {}

    public function handle(BindTaskCheckCommand $command): void
    {
        $receipt = $this->receipts->find($command->runId, $command->receiptId);
        $available = $receipt->filter(self::isAvailable(...));

        if ($available->isEmpty()) {
            return;
        }

        $result = $available->get();

        $this->attachResult($result);
    }

    private static function isAvailable(PublishedResult $result): bool
    {
        return $result->outcome !== ResultOutcome::Unavailable;
    }

    private function attachResult(PublishedResult $result): void
    {
        $context = ResolverContext::of(['result' => $result]);
        $found = ResolverFactory::build(TaskForResult::class, $context)->checkOf($result);

        if ($found->isEmpty()) {
            return;
        }

        $check = $found->get();

        $check->bind($result);
    }
}
