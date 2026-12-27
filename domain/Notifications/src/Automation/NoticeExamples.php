<?php

declare(strict_types=1);

namespace Domain\Notifications\Automation;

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
 * The examples that notify the user.
 */
#[RequiresOptionalDomain(AutomationDomain::class)]
final readonly class NoticeExamples implements ExampleSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function examples(): array
    {
        return [self::blockedAgent(), self::siteDown()];
    }

    /**
     * A notice once an agent says it is blocked.
     */
    private static function blockedAgent(): AutomationExample
    {
        return new AutomationExample(
            key: 'blocked',
            position: 60,
            words: 'notifications.automation.example.blocked',
            icon: Icon::Bell,
            tone: ExampleTone::Orange,
            tabs: [ExampleTab::Alerts],
            trigger: ExampleTrigger::onPhrase(__('notifications.automation.example.blocked.phrase')),
            texts: ['text'],
            actionKey: NotifyRecipient::KEY,
        );
    }

    /**
     * A notice once a site does not answer.
     */
    private static function siteDown(): AutomationExample
    {
        return new AutomationExample(
            key: 'site',
            position: 80,
            words: 'notifications.automation.example.site',
            icon: Icon::Power,
            tone: ExampleTone::Red,
            tabs: [ExampleTab::Alerts],
            trigger: ExampleTrigger::whenFails(
                'curl -fsS https://site.example',
                5,
                __('notifications.automation.example.site.explanation'),
            ),
            texts: ['text'],
            actionKey: NotifyRecipient::KEY,
        );
    }
}
