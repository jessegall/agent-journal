<?php

declare(strict_types=1);

namespace App\Agents\Drivers\Commands\RetryDriverRequest;

use App\Agents\DriverRequestLedger;
use App\Agents\Drivers\Enums\RecoveryAction;
use App\Agents\Drivers\Enums\RetryOutcome;
use App\Bus\Contracts\CommandHandler;
use App\Exceptions\DriverRequestRefused;
use App\Models\Drivers\DriverRequest;
use App\Models\Drivers\RetryAttempt;

final readonly class RetryDriverRequestHandler implements CommandHandler
{
    private const string CANCELLED_BY_USER = 'The user retried the request.';

    public function __construct(private DriverRequestLedger $recovery) {}

    public function handle(RetryDriverRequestCommand $command): int
    {
        $request = DriverRequest::findLockedById($command->requestId);

        // A second tab retrying the same failure gets the attempt the first one made.
        if ($request->wasRetriedFrom($command->expectedRowVersion)) {
            return $request->row_version;
        }

        $request = $this->recovery->lockedAt($command->requestId, $command->expectedRowVersion);

        if (! $request->canRetry()) {
            throw DriverRequestRefused::notRetriable($request->id, $request->progress->value);
        }

        if (! $request->canRetrySafely()) {
            throw DriverRequestRefused::noEffectUnproven($request->id);
        }

        // The user's own Retry ends the waiting series; the new version's next failure starts a fresh one.
        $attempt = RetryAttempt::findForVersion($request);

        if ($attempt !== null) {
            $attempt->settle(RetryOutcome::Cancelled, self::CANCELLED_BY_USER);
        }

        $request->retrySafely();

        return $this->recovery->record($request, RecoveryAction::Retried, $command->reason);
    }
}
