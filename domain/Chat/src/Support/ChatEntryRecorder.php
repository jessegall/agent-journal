<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Messages\Exceptions\InboxUnavailable;
use App\Records\Contracts\AuthoredModel;
use App\Support\Resolver\Attributes\Resolver;
use Carbon\CarbonImmutable;
use Domain\Chat\Enums\ChatMessageType;
use Domain\Chat\Models\ChatMessage;
use Domain\Chat\Resolvers\ChatMessageResolver;

/**
 * The chat entries of sources: each source is recorded in its inbox's chat once, and a replay that names another
 * inbox is refused.
 */
final readonly class ChatEntryRecorder
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ChatMessageResolver $message,

    ) {}

    /**
     * The source's entry in the inbox's chat: the one recorded before, or a new one after the inbox's latest entry.
     *
     * @throws InboxUnavailable
     */
    public function entryFor(string $inboxId, AuthoredModel $source, ChatMessageType $type, CarbonImmutable $at): ChatMessage
    {
        $recorded = $this->message->forSource($source)->optional()->resolve();
        $recorded->forAll(fn (ChatMessage $entry) => $entry->assertInInbox($inboxId));

        return $recorded->getOrCall(fn (): ChatMessage => $this->newEntry($inboxId, $source, $type, $at));
    }

    private function newEntry(string $inboxId, AuthoredModel $source, ChatMessageType $type, CarbonImmutable $at): ChatMessage
    {
        $latest = $this->message->newestInInbox($inboxId)->locked()->optional()->resolve();

        return ChatMessage::create($inboxId, $source, $type, $at, $latest);
    }
}
