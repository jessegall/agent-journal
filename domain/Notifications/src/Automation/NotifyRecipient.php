<?php

declare(strict_types=1);

namespace Domain\Notifications\Automation;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use Domain\Automation\Attributes\ActionKey;
use Domain\Automation\AutomationDomain;
use Domain\Automation\Contracts\Action;
use Domain\Automation\Data\ActionDescriptionData;
use Domain\Automation\Data\ChosenActionData;
use Domain\Automation\Data\OutcomeData;
use Domain\Automation\Dto\Execution;
use Domain\Notifications\Commands\CreateNotification\CreateNotificationCommand;
use Domain\Notifications\Data\CreateNotificationData;
use Domain\Notifications\Models\Notification;
use Override;

/**
 * Notifies the person who chose it as the automation was saved, whoever changes the automation later.
 */
#[ActionKey(self::KEY)]
#[RequiresOptionalDomain(AutomationDomain::class)]
final readonly class NotifyRecipient implements Action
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
