<?php

declare(strict_types=1);

namespace Domain\Delegation\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Automation\AutomationDomain;
use Domain\Automation\Contracts\AutomationApi;

/**
 * Continues the state response in the same live hook request after the stack commits.
 */
#[RequiresOptionalDomain(AutomationDomain::class)]
final readonly class ResumeChildStart implements Job
{
    public function __construct(
        public string $requestId,
        public int $version,
        public RunOrigin $origin,
    ) {}

    /**
     * Gives the run a separate transaction in which to record the dispatch or its refusal.
     */
    public function handle(AutomationApi $automations): void
    {
        $automations->resumeRun($this->requestId, $this->version, $this->origin);
    }
}
