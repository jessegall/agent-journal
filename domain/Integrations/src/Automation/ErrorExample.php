<?php

declare(strict_types=1);

namespace Domain\Integrations\Automation;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use Domain\Automation\AutomationDomain;
use Domain\Automation\Contracts\ExampleSource;
use Domain\Automation\Dto\AutomationExample;
use Domain\Automation\Dto\ExampleTrigger;
use Domain\Automation\Enums\ExampleTab;
use Domain\Automation\Enums\ExampleTone;
use Domain\Automation\Enums\RepeatType;
use Override;

/**
 * The example that reads the new errors of a service and makes a task for each.
 */
#[RequiresOptionalDomain(AutomationDomain::class)]
final readonly class ErrorExample implements ExampleSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function examples(): array
    {
        return [self::newErrors()];
    }

    /**
     * A task for each new error.
     */
    private static function newErrors(): AutomationExample
    {
        return new AutomationExample(
            key: 'errors',
            position: 10,
            words: 'integrations.automation.example.errors',
            icon: Icon::Activity,
            tone: ExampleTone::Red,
            tabs: [ExampleTab::Tasks],
            trigger: ExampleTrigger::dailyAt('09:00', RepeatType::Weekdays),
            texts: ['text'],
            services: ['Sentry', 'GitHub'],
            serviceIcon: Icon::Sentry,
        );
    }
}
