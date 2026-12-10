<?php

declare(strict_types=1);

namespace App\Messages;

use App\Actors\ActorReference;
use App\Inboxes\Models\Inbox;
use App\Messages\Models\Message;
use App\Records\Contracts\ChangeSource;
use App\Records\Dtos\RecordChange;
use App\Records\Enums\RecordChangeType;
use App\Resolvers\Actors\ActorNameResolver;
use App\Resolvers\Inboxes\MessageWindowInboxResolver;
use App\Support\ActorNameRegistry;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * The messages sent in a window, between agents and with the owner, each with who sent it and the start of its text.
 *
 * @deprecated
 */
final readonly class MessageChangeSource implements ChangeSource
{
    public const int CHANGE_LIMIT = 300;

    public const int TEXT_LIMIT = 600;

    public function changesBetween(CarbonImmutable $from, CarbonImmutable $until): array
    {
        $messages = self::sentBetween($from, $until);
        $senders = [...$messages->map(self::senderOf(...))->values()];
        $names = ActorNameResolver::of($senders)->resolve();
        $changes = [];

        foreach ($messages as $message) {
            $changes[] = self::changeOf($message, $names);
        }

        return $changes;
    }

    /**
     * The message as a change made by its sender, under the sender's name and the start of its text.
     */
    private static function changeOf(Message $message, ActorNameRegistry $names): RecordChange
    {
        $sender = self::senderOf($message);
        $name = $names->nameOf($sender) ?? $sender->text();
        $text = mb_strimwidth($message->body, 0, self::TEXT_LIMIT, '…');

        return new RecordChange("message {$message->number}", RecordChangeType::Created, "{$name}: {$text}", $message->created_at);
    }

    /**
     * The newest messages sent in the window, read through the inboxes that hold them.
     *
     * @return Collection<int, Message>
     */
    private static function sentBetween(CarbonImmutable $from, CarbonImmutable $until): Collection
    {
        $inboxes = MessageWindowInboxResolver::between($from, $until)->resolve();
        $messages = $inboxes->flatMap(static fn (Inbox $inbox) => $inbox->messages);

        return $messages->sortByDesc('created_at')->take(self::CHANGE_LIMIT)->values();
    }

    private static function senderOf(Message $message): ActorReference
    {
        return ActorReference::fromStored($message->sender_type, $message->sender_id);
    }
}
