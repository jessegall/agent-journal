<?php

declare(strict_types=1);

namespace Domain\Automation\Actions;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use Domain\Automation\Attributes\ActionKey;
use Domain\Automation\Contracts\ActsInHome;
use Domain\Automation\Contracts\AskedInWords;
use Domain\Automation\Contracts\LinksReceipts;
use Domain\Automation\Data\ActionDescriptionData;
use Domain\Automation\Data\AutomatedMessageData;
use Domain\Automation\Data\ChosenActionData;
use Domain\Automation\Data\OutcomeData;
use Domain\Automation\Dto\Execution;
use Domain\Automation\Dto\SpokenText;
use Domain\Automation\Support\AutomatedMessageWriter;
use Domain\Chat\ChatDomain;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Override;

/**
 * Sends a message in the home chat or in the chosen destination.
 */
#[ActionKey(self::KEY)]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class SendMessage implements ActsInHome, AskedInWords, LinksReceipts
{
    /**
     * The key an automation names it by.
     */
    public const string KEY = 'chat.send_message';

    public function __construct(
        private AutomatedMessageWriter $writer,
        private InboxesApi $inboxes,
        private CurrentActor $current,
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
     * The request for the agent of the chat, as in "tell me what we shipped", or the words of a message, as in
     * "send" with a text in quotes. Such a request goes to the agent as it stands, since only an answer tells anything.
     */
    #[Override]
    public function inputFrom(string $words): Option
    {
        $text = SpokenText::of($words);

        if (preg_match('/^tell me\s+\S/iu', $text->text) === 1) {
            return new Some(['text' => $text->capitalised()->text]);
        }

        if (preg_match('/^send\s+("[^"]+"|“[^”]+”)$/iu', $text->text, $parts) === 1) {
            return new Some(['text' => SpokenText::of($parts[1])->withoutQuotes()->text]);
        }

        return new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function describe(): ActionDescriptionData
    {
        return ActionDescriptionData::from([
            'label' => __('automation.chat.send_message.label'),
            'doneLabel' => __('automation.chat.send_message.done'),
            'needsText' => true,
            'icon' => Icon::Speech,
            'sendsToChat' => true,
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function chatField(): Option
    {
        return new Some('to');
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

    /**
     * The message address when the viewer can read its inbox.
     */
    #[Override]
    public function receiptAddress(RecordReference $receipt, RecordReference $home): Option
    {
        if (! $receipt->isOf(Message::class) || ! $home->isOf(Inbox::class)) {
            return None::create();
        }

        $filters = MessageFilters::all()->only($receipt->id);

        foreach ($this->inboxes->findMessages($filters, new MessageHeaders()) as $message) {
            if ($this->inboxes->exists(InboxFilters::visibleTo($this->current->actor())->only($message->inboxId))) {
                $address = route('chats.messages.show', [
                    'inbox' => $message->inboxId,
                    'message' => $receipt->id,
                ]);

                return new Some($address);
            }
        }

        return None::create();
    }
}
