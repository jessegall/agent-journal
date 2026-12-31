<?php

declare(strict_types=1);

namespace Domain\Delegation\Automation;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Automation\AutomationDomain;
use Domain\Automation\AutomationFilters;
use Domain\Automation\Contracts\AutomationApi;
use Domain\Delegation\Contracts\ChildStartStateSource;
use Domain\Delegation\Jobs\RequestChildStart;
use Domain\Delegation\States\StartChildState;
use Override;

/**
 * Gives the state for a child agent an automation asks for, while its run still waits.
 */
#[RequiresOptionalDomain(AutomationDomain::class)]
final readonly class AutomationChildStartStateSource implements ChildStartStateSource
{
    public function __construct(private AutomationApi $automations) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function stateFor(RequestChildStart $request): Option
    {
        $isWaiting = $this->automations->exists(
            AutomationFilters::waitingOnRun($request->requestId, $request->version),
        );

        if (! $isWaiting) {
            return new None();
        }

        return new Some(StartChildState::class);
    }
}
