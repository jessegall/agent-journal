<?php

declare(strict_types=1);

namespace Domain\Chat\Automation;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Automation\Attributes\ActionKey;
use Domain\Automation\AutomationDomain;
use Domain\Automation\Contracts\Action;
use Domain\Automation\Data\ActionDescriptionData;
use Domain\Automation\Data\ChosenActionData;
use Domain\Automation\Data\OutcomeData;
use Domain\Automation\Dto\Execution;
use Override;

/**
 * Sends a message in the chat the automation stands in.
 */
#[ActionKey(self::KEY)]
#[RequiresOptionalDomain(AutomationDomain::class)]
final readonly class SendMessage implements Action
{
    /**
     * The key an automation names it by.
     */
    public const string KEY = 'chat.send_message';

    public function __construct(private AutomatedMessageWriter $writer) {}

    /**
     * The choice to say the text.
     */
    public static function saying(string $text): ChosenActionData
    {
        return new ChosenActionData(self::KEY, ['text' => $text]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function describe(): ActionDescriptionData
    {
        return new ActionDescriptionData(__('chat.automations.send_message.label'), __('chat.automations.send_message.done'), needsText: true);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function assertTakes(array $input): void
    {
        AutomatedMessageData::validateAndCreate($input);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function perform(Execution $execution): OutcomeData
    {
        $said = AutomatedMessageData::validateAndCreate($execution->action->input);
        $message = $this->writer->write($execution->place->id, $execution->runId, $said->text);

        return OutcomeData::completed($message);
    }
}
