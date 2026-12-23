<?php

declare(strict_types=1);

namespace Domain\Chat\Automation;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Automation\Attributes\ActionKey;
use Domain\Automation\AutomationDomain;
use Domain\Automation\Contracts\ActsInHome;
use Domain\Automation\Contracts\LinksReceipts;
use Domain\Automation\Data\ActionDescriptionData;
use Domain\Automation\Data\ChosenActionData;
use Domain\Automation\Data\OutcomeData;
use Domain\Automation\Dto\Execution;
use Domain\Chat\Policies\ChatPolicy;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Override;

/**
 * Sends a message in the home chat or in the chosen destination.
 */
#[ActionKey(self::KEY)]
#[RequiresOptionalDomain(AutomationDomain::class)]
final readonly class SendMessage implements ActsInHome, LinksReceipts
{
    /**
     * The key an automation names it by.
     */
    public const string KEY = 'chat.send_message';

    public function __construct(
        private AutomatedMessageWriter $writer,
        private InboxesApi $inboxes,
        private ChatPolicy $policy,
    ) {}

    /**
     * The choice to say the text.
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
            'label' => __('chat.automations.send_message.label'),
            'doneLabel' => __('chat.automations.send_message.done'),
            'needsText' => true,
        ]);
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
        $input = AutomatedMessageData::validateAndCreate($execution->action->input);
        $to = $input->to->getOrElse($execution->home->id);
        $message = $this->writer->write($to, $execution->runId, $input->text);

        return OutcomeData::completed($message);
    }

    /** The message address when the viewer can read its inbox. */
    #[Override]
    public function receiptAddress(RecordReference $receipt, RecordReference $home): Option
    {
        if (! $receipt->isOf(Message::class) || ! $home->isOf(Inbox::class)) {
            return None::create();
        }

        $filters = MessageFilters::acrossInboxes()->only($receipt->id);

        foreach ($this->inboxes->messageHeaders($filters) as $message) {
            if ($this->policy->view($message->inboxId)) {
                $address = route('chats.show', [
                    'inbox' => $message->inboxId,
                    'message' => $receipt->id,
                ]);

                return new Some($address);
            }
        }

        return None::create();
    }
}
