<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use App\Engine\Drivers\Accounts\Commands\RecordUsageLimits\RecordUsageLimitsCommand;
use App\Engine\Drivers\Accounts\Data\RecordUsageLimitsData;
use App\Engine\Drivers\Accounts\Data\UsageLimitData;

/**
 * Reports the limits of an account's subscription as used up.
 */
trait UsesUpAccounts
{
    /**
     * Uses up the account's limit until the given number of hours from now; a past moment is a window that started again.
     */
    private function useUp(string $accountId, int $hours = 5): void
    {
        $limit = UsageLimitData::ofReport(300, 100, now()->addHours($hours)->getTimestamp());

        $this->dispatch(new RecordUsageLimitsCommand($accountId, RecordUsageLimitsData::new([$limit])));
    }
}
