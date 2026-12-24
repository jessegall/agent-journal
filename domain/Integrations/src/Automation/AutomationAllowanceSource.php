<?php

declare(strict_types=1);

namespace Domain\Integrations\Automation;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Automation\AutomationDomain;
use Domain\Automation\Contracts\AutomationApi;
use Domain\Integrations\Contracts\WorkAllowanceSource;
use Domain\Integrations\Dto\WorkAllowance;
use Override;

/**
 * What the owners of integrations allowed for one automation, for as long as an agent works on it.
 */
#[RequiresOptionalDomain(AutomationDomain::class)]
final readonly class AutomationAllowanceSource implements WorkAllowanceSource
{
    public function __construct(private AutomationApi $automations, private NamedAccountFinder $accounts) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function allowancesFor(string $actorId): array
    {
        $allowances = [];

        foreach ($this->automations->allowancesOf($actorId) as $allowance) {
            foreach ($this->accounts->idsOf([$allowance->reference]) as $accountId) {
                $allowances[] = new WorkAllowance($accountId, $allowance->version, $allowance->allowedBy);
            }
        }

        return $allowances;
    }
}
