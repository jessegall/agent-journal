<?php

declare(strict_types=1);

namespace App\Agents;

use App\Agents\Inputs\FailureDetails;
use App\Bus\Answers\AnswerFrames;
use App\Events\Sessions\DriverFailed;
use App\Models\Drivers\FailureReceipt;
use App\Models\Sessions\SessionProcess;
use App\Support\Inputs\Values\HookIdentity;
use App\Support\StackTransaction;

/**
 * Receives a driver's failure notification once per native event and publishes it as a safe fact; a retry of the
 * same event publishes nothing.
 */
final readonly class RecordDriverFailure
{
    public function __construct(private AnswerFrames $answers, private StackTransaction $transaction) {}

    public function record(HookIdentity $hook, FailureDetails $details): void
    {
        // A hook call runs no command, so the receipt and its fact commit in a unit of their own.
        $this->transaction->run(fn () => $this->recordOnce($hook, $details));
    }

    private function recordOnce(HookIdentity $hook, FailureDetails $details): void
    {
        if (! FailureReceipt::create($hook, $details->failure)) {
            return;
        }

        $start = SessionProcess::findLatestOfSession($hook->sessionId);

        $failed = new DriverFailed(
            $hook->agentId,
            $hook->sessionId,
            $details->driver,
            $details->failure,
            $start?->accountIdentity,
            $start?->account_generation,
        );

        $this->answers->afterCommit($failed);
    }
}
