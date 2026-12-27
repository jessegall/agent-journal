<?php

declare(strict_types=1);

namespace Domain\Delegation\Automation;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use Domain\Automation\AutomationDomain;
use Domain\Automation\Contracts\ExampleSource;
use Domain\Automation\Dto\AutomationExample;
use Domain\Automation\Dto\ExampleTrigger;
use Domain\Automation\Enums\ExampleTab;
use Domain\Automation\Enums\ExampleTone;
use Override;

/**
 * The example that starts an agent by the clock.
 */
#[RequiresOptionalDomain(AutomationDomain::class)]
final readonly class BranchExample implements ExampleSource
{
    private const int MONDAY = 1;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function examples(): array
    {
        return [self::oldBranches()];
    }

    /**
     * The merged branches, removed every week.
     */
    private static function oldBranches(): AutomationExample
    {
        return new AutomationExample(
            key: 'branches',
            position: 100,
            words: 'delegation.automation.example.branches',
            icon: Icon::Branch,
            tone: ExampleTone::Green,
            tabs: [ExampleTab::Code],
            trigger: ExampleTrigger::weeklyOn(self::MONDAY, '07:00'),
            texts: ['profile', 'role', 'work'],
            actionKey: StartAgent::KEY,
        );
    }
}
