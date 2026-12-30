<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Support;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Records\RecordReference;
use Domain\Plans\Contracts\PlansApi;

/**
 * A job that is not queued and says yes to a plan about the record.
 */
final readonly class SaysYesJob implements Job
{
    public function __construct(public RecordReference $subject) {}

    public function handle(PlansApi $plans): void
    {
        $plans->approveAhead($this->subject);
    }
}
