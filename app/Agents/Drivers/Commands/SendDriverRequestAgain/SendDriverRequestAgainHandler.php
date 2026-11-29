<?php

declare(strict_types=1);

namespace App\Agents\Drivers\Commands\SendDriverRequestAgain;

use App\Agents\Drivers\Enums\DriverOperation;
use App\Agents\Drivers\Enums\RetryOutcome;
use App\Bus\Contracts\CommandHandler;
use App\Exceptions\DriverRequestRefused;
use App\Models\Agents\AgentRuntime;
use App\Models\Drivers\DriverRequest;
use App\Models\Drivers\RetryAttempt;
use App\Values\DriverRequestPayload;

final readonly class SendDriverRequestAgainHandler implements CommandHandler
{
    private const string KEY_PREFIX = 'again-';

    private const string CANCELLED_BY_USER = 'The user sent the request again.';

    public function handle(SendDriverRequestAgainCommand $command): string
    {
        $original = DriverRequest::findLockedById($command->requestId);
        $runtime = AgentRuntime::query()->findOrFail($original->agent_runtime_id);
        $key = self::KEY_PREFIX.$original->id;

        // A second press answers the request the first one made.
        $sent = DriverRequest::query()->ofAgentRuntime($runtime->id)->withIdempotencyKey($key)->first();

        if ($sent !== null) {
            return $sent->getKey();
        }

        if (! $original->canSendAgain()) {
            throw DriverRequestRefused::notUncertain($original->id, $original->progress->value);
        }

        if (! $command->confirmsPossibleDuplicate) {
            throw DriverRequestRefused::duplicateNotConfirmed($original->id);
        }

        // Sending again ends any waiting series of the original; automatic retries never send again.
        $attempt = RetryAttempt::findForVersion($original);

        if ($attempt !== null) {
            $attempt->settle(RetryOutcome::Cancelled, self::CANCELLED_BY_USER);
        }

        $again = DriverRequest::create(
            $runtime,
            DriverOperation::Deliver,
            $key,
            DriverRequestPayload::parts($original->partList()),
        );

        $again->accept();
        $again->markPossibleDuplicateOf($original);

        return $again->getKey();
    }
}
