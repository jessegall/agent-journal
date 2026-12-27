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
use Domain\Delegation\DelegationDomain;
use Override;

/**
 * The example that has another agent look at each task that is done.
 */
#[RequiresOptionalDomain(AutomationDomain::class)]
#[RequiresOptionalDomain(DelegationDomain::class)]
final readonly class ReviewExample implements ExampleSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function examples(): array
    {
        return [self::finishedTasks()];
    }

    /**
     * A second look at each task that is done.
     */
    private static function finishedTasks(): AutomationExample
    {
        return new AutomationExample(
            key: 'review',
            position: 40,
            words: 'tasks.automation.example.review',
            icon: Icon::Agents,
            tone: ExampleTone::Blue,
            tabs: [ExampleTab::Code, ExampleTab::Tasks],
            trigger: ExampleTrigger::onEvent('tasks.completed'),
            texts: ['profile', 'role', 'work'],
            actionKey: 'delegation.start_child',
        );
    }
}
