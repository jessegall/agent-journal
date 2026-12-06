<?php

declare(strict_types=1);

namespace App\Messages;

use App\Actors\ActorReference;
use App\Actors\Contracts\ActorBatchLabelProvider;
use App\Messages\Models\Message;
use App\Records\Contracts\ChangeSource;
use App\Records\Dtos\RecordChange;
use App\Records\Enums\RecordChangeType;
use App\Resolvers\Messages\MessageResolver;
use App\Support\Resolver\Attributes\Resolver;
use Carbon\CarbonImmutable;

/**
 * The messages sent in a window, between agents and with the owner, each with who sent it and the start of its text.
 */
final readonly class MessageChangeReader implements ChangeSource
{
    public const int CHANGE_LIMIT = 300;

    public const int TEXT_LIMIT = 600;

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private MessageResolver $message,

        // ----------[ Dependencies ]----------

        private ActorBatchLabelProvider $labels,

    ) {}

    public function changesBetween(CarbonImmutable $from, CarbonImmutable $until): array
    {
        $messages = $this->message->sentBetween($from, $until, self::CHANGE_LIMIT)->many()->resolve();
        $messageSenders = array_map(self::senderOf(...), $messages->all());
        $senders = array_values($messageSenders);
        $names = $this->labels->labelsFor($senders);
        $changes = [];

        foreach ($messages as $message) {
            $sender = self::senderOf($message);
            $name = $names->nameOf($sender) ?? $sender->text();
            $text = mb_strimwidth($message->body, 0, self::TEXT_LIMIT, '…');
            $changes[] = new RecordChange("message {$message->number}", RecordChangeType::Created, "{$name}: {$text}", $message->created_at);
        }

        return $changes;
    }

    private static function senderOf(Message $message): ActorReference
    {
        return ActorReference::fromStored($message->sender_type, $message->sender_id);
    }
}
