<?php

declare(strict_types=1);

namespace App\Accounts\Commands\CancelAccountStarts;

use App\Agents\Enums\SessionProcessStatus;
use App\Bus\Answers\AfterCommit;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Events\Sessions\AccountUseChanged;
use App\Hosts\Commands\StopHostProcess\StopHostProcessCommand;
use App\Models\Hosts\HostProcess;
use App\Models\Sessions\SessionProcess;
use App\Support\RecordIdentity;
use App\Values\HostInstructionSource;
use Carbon\CarbonImmutable;
use Generator;

#[AtomicChildren('The processes are told to stop in the transaction that cancels the starts.')]
final readonly class CancelAccountStartsHandler implements CommandHandler
{
    /**
     * How long a stopped process of the account may take to end on its own, and then to be killed.
     */
    private const int STOP_GRACE_MS = 5000;

    private const int STOP_FORCE_MS = 5000;

    /**
     * @return Generator<int, StopHostProcessCommand|AfterCommit, string|null, int>
     */
    public function handle(CancelAccountStartsCommand $command): Generator
    {
        $cancelled = $this->cancelPendingOf($command->account);

        yield from $this->stopProcessesOf($command->account);

        if ($cancelled > 0) {
            yield new AfterCommit(new AccountUseChanged($command->account));
        }

        return $cancelled;
    }

    /**
     * Stops every live process of the account's starts, so each start ends with its process and the account's uses
     * run out; the account's sign-in waits for that.
     */
    /**
     * @return Generator<int, StopHostProcessCommand, string|null, void>
     */
    private function stopProcessesOf(RecordIdentity $account): Generator
    {
        $processes = HostProcess::query()->live()
            ->ofStarts(SessionProcess::query()->supervised()->onAccount($account)->ids())
            ->get();

        foreach ($processes as $process) {
            $stop = new StopHostProcessCommand(
                $process->id,
                self::STOP_GRACE_MS,
                self::STOP_FORCE_MS,
                HostInstructionSource::fromJournal(),
            );

            yield $stop;
        }
    }

    /**
     * Cancels the account's starts that no host has claimed yet, so they never make a process, and answers how many.
     */
    private function cancelPendingOf(RecordIdentity $account): int
    {
        return SessionProcess::query()->supervised()
            ->onAccount($account)
            ->pending()
            ->update(['status' => SessionProcessStatus::Cancelled->value, 'ended_at' => CarbonImmutable::now()]);
    }
}
