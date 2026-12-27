<?php

declare(strict_types=1);

namespace Domain\Notifications\Automation;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use Domain\Automation\Attributes\ActionKey;
use Domain\Automation\AutomationDomain;
use Domain\Automation\Contracts\Action;
use Domain\Automation\Contracts\AskedInWords;
use Domain\Automation\Data\ActionDescriptionData;
use Domain\Automation\Data\ChosenActionData;
use Domain\Automation\Data\OutcomeData;
use Domain\Automation\Dto\Execution;
use Domain\Automation\Dto\SpokenText;
use Domain\Notifications\Commands\CreateNotification\CreateNotificationCommand;
use Domain\Notifications\Data\CreateNotificationData;
use Domain\Notifications\Models\Notification;
use Override;

/**
 * Notifies the person who chose it as the automation was saved, whoever changes the automation later.
 */
#[ActionKey(self::KEY)]
#[RequiresOptionalDomain(AutomationDomain::class)]
final readonly class NotifyRecipient implements Action, AskedInWords
{
    /**
     * The key an automation names it by.
     */
    public const string KEY = 'notifications.create';

    public function __construct(private CommandBus $commands) {}

    /**
     * The choice to notify who makes it, with the text.
     */
    public static function saying(string $text): ChosenActionData
    {
        return ChosenActionData::from([
            'key' => self::KEY,
            'input' => ['text' => $text],
        ]);
    }

    /**
     * The text of "notify me: the build is ready"; empty for "notify me" alone.
     */
    #[Override]
    public function inputFrom(string $words): Option
    {
        if (preg_match('/^notify me(?:\s*:\s*(.+))?$/iu', trim($words), $parts) !== 1) {
            return new None();
        }

        if (! isset($parts[1])) {
            return new Some([]);
        }

        return new Some(['text' => SpokenText::of($parts[1])->withoutQuotes()->capitalised()->text]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function describe(): ActionDescriptionData
    {
        return ActionDescriptionData::from([
            'label' => __('notifications.automation.label'),
            'doneLabel' => __('notifications.automation.done'),
            'namesRecipient' => true,
            'icon' => Icon::Bell,
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function chatField(): Option
    {
        return new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function assertTakes(array $input): void
    {
        AutomatedNoticeData::validateAndCreate($input);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function perform(Execution $execution): OutcomeData
    {
        $notice = AutomatedNoticeData::validateAndCreate($execution->action->input);
        $data = CreateNotificationData::new($execution->title, $notice->text, $execution->action->recipientId);
        $created = $this->commands->dispatch(new CreateNotificationCommand($data));

        return OutcomeData::completed(RecordReference::to(Notification::class, $created->id));
    }
}
