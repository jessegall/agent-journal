<?php

declare(strict_types=1);

namespace Domain\Questions\Automation;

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
 * The example that keeps each answer.
 */
#[RequiresOptionalDomain(AutomationDomain::class)]
final readonly class DecisionExample implements ExampleSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function examples(): array
    {
        return [self::keptDecisions()];
    }

    /**
     * Each answer, kept in a document.
     */
    private static function keptDecisions(): AutomationExample
    {
        return new AutomationExample(
            key: 'decisions',
            position: 90,
            words: 'questions.automation.example.decisions',
            icon: Icon::Book,
            tone: ExampleTone::Teal,
            tabs: [ExampleTab::Reports],
            trigger: ExampleTrigger::onEvent('questions.answered'),
            texts: ['text'],
        );
    }
}
