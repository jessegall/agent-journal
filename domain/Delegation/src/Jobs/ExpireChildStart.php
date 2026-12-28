<?php

declare(strict_types=1);

namespace Domain\Delegation\Jobs;

use App\Engine\Bus\Contracts\RecoverableJob;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Automation\AutomationDomain;
use Domain\Automation\Contracts\AutomationApi;

/**
 * Records the expiry of a start after the actor's stack has committed.
 */
#[RequiresOptionalDomain(AutomationDomain::class)]
final readonly class ExpireChildStart implements RecoverableJob
{
    public function __construct(public string $requestId, public int $version) {}

    /**
     * Fails the same attempt if it still exists and is waiting.
     */
    public function handle(AutomationApi $automations): void
    {
        $automations->expireRun($this->requestId, $this->version);
    }
}
