<?php

declare(strict_types=1);

namespace Domain\Tasks\Automation;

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
 * The example that makes a task by the clock.
 */
#[RequiresOptionalDomain(AutomationDomain::class)]
final readonly class PackageExample implements ExampleSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function examples(): array
    {
        return [self::oldPackages()];
    }

    /**
     * A task each month to update the packages.
     */
    private static function oldPackages(): AutomationExample
    {
        return new AutomationExample(
            key: 'packages',
            position: 70,
            words: 'tasks.automation.example.packages',
            icon: Icon::Layers,
            tone: ExampleTone::Violet,
            tabs: [ExampleTab::Code, ExampleTab::Tasks],
            trigger: ExampleTrigger::monthlyAt('09:00'),
            texts: ['title', 'brief'],
            actionKey: 'tasks.create',
        );
    }
}
