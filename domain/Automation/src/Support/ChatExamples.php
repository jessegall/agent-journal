<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use Domain\Automation\Contracts\ExampleSource;
use Domain\Automation\Dto\AutomationExample;
use Domain\Automation\Dto\ExampleTrigger;
use Domain\Automation\Enums\ExampleTab;
use Domain\Automation\Enums\ExampleTone;
use Domain\Automation\Enums\RepeatType;
use Domain\Chat\ChatDomain;
use Override;

/**
 * The examples that ask the agent of the chat for something, and need no other domain.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class ChatExamples implements ExampleSource
{
    private const int FRIDAY = 5;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function examples(): array
    {
        return [self::failingTests(), self::morningPlan(), self::releaseNotes()];
    }

    /**
     * The tests, repaired once they fail.
     */
    private static function failingTests(): AutomationExample
    {
        return new AutomationExample(
            key: 'tests',
            position: 20,
            words: 'automation.example.tests',
            icon: Icon::Terminal,
            tone: ExampleTone::Orange,
            tabs: [ExampleTab::Code],
            trigger: ExampleTrigger::whenFails(
                __('automation.example.tests.command'),
                30,
                __('automation.example.tests.explanation'),
            ),
            texts: ['text'],
        );
    }

    /**
     * What is open, every morning.
     */
    private static function morningPlan(): AutomationExample
    {
        return new AutomationExample(
            key: 'plan',
            position: 30,
            words: 'automation.example.plan',
            icon: Icon::Sun,
            tone: ExampleTone::Yellow,
            tabs: [ExampleTab::Reports],
            trigger: ExampleTrigger::dailyAt('08:30', RepeatType::Weekdays),
            texts: ['text'],
        );
    }

    /**
     * What changed, at the end of the week.
     */
    private static function releaseNotes(): AutomationExample
    {
        return new AutomationExample(
            key: 'notes',
            position: 50,
            words: 'automation.example.notes',
            icon: Icon::Documents,
            tone: ExampleTone::Cyan,
            tabs: [ExampleTab::Reports],
            trigger: ExampleTrigger::weeklyOn(self::FRIDAY, '16:00'),
            texts: ['text'],
        );
    }
}
