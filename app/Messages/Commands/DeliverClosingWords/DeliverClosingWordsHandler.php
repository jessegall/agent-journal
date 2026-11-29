<?php

declare(strict_types=1);

namespace App\Messages\Commands\DeliverClosingWords;

use App\Bus\Contracts\CommandHandler;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Messages\Exceptions\ClosingWordsRefused;
use App\Messages\MessageParticipants;
use App\Models\Drivers\DriverTurn;
use App\Models\Messages\MessageReadEntry;
use App\Sessions\Contracts\CurrentSession;
use Generator;

/**
 * Sends the pending closing words under the turn's lock, into the inbox of the message the agent read last.
 */
final readonly class DeliverClosingWordsHandler implements CommandHandler
{
    public function __construct(
        private CurrentSession $session,
        private MessageParticipants $participants,
    ) {}

    /**
     * @return Generator<int, SendMessageCommand, string, string>
     *
     * @throws ClosingWordsRefused
     */
    public function handle(DeliverClosingWordsCommand $command): Generator
    {
        $agent = $this->participants->reader($command->dispatchedBy());
        $turn = DriverTurn::findWithClosingWordsOf($this->session->sessionId()) ?? throw ClosingWordsRefused::noOffer();

        if ($turn->delivered_message_id !== null) {
            return $turn->delivered_message_id;
        }

        $words = $turn->closing_words ?? throw ClosingWordsRefused::noOffer();

        $lastRead = MessageReadEntry::query()
            ->latestOf($agent)
            ->withMessage()
            ->firstOr(fn () => throw ClosingWordsRefused::nothingRead());

        $messageId = yield new SendMessageCommand($lastRead->message->inbox_id, $words);

        $turn->markClosingWordsDelivered($messageId, $agent->participantId());

        return $messageId;
    }
}
