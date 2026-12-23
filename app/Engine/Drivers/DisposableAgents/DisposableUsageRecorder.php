<?php

declare(strict_types=1);

namespace App\Engine\Drivers\DisposableAgents;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\Commands\RecordAccountUsage\RecordAccountUsageCommand;
use App\Engine\Drivers\Accounts\Data\RecordAccountUsageData;
use App\Engine\Drivers\Accounts\Dto\UsageReceipt;
use App\Engine\Options\Some;
use Throwable;

/**
 * Adds the tokens of disposable agents to the week of the account that paid for them, each try once. What fails is
 * tried again later, without asking anything again.
 */
final readonly class DisposableUsageRecorder
{
    public function __construct(private CommandBus $commands, private DisposableAttemptLog $attempts) {}

    /**
     * Adds every try that is not counted yet.
     */
    public function __invoke(): void
    {
        foreach ($this->attempts->uncounted() as $attempt) {
            try {
                $this->record($attempt);
            } catch (Throwable $failure) {
                report($failure);
            }
        }
    }

    /**
     * Adds the tokens of the try, under a receipt of its own.
     */
    private function record(DisposableAttempt $attempt): void
    {
        $this->commands->dispatch(new RecordAccountUsageCommand(
            $attempt->accountId,
            RecordAccountUsageData::new($attempt->usedTokens),
            new Some(new UsageReceipt("disposable:{$attempt->id}", $attempt->endedAt)),
        ));

        $this->attempts->markCounted($attempt->id);
    }
}
