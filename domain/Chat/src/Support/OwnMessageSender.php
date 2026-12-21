<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Option;
use Domain\Chat\Http\Requests\WriteChatMessageRequest;
use Domain\Core\Inboxes\Commands\UpdateMessage\UpdateMessageCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Data\UpdateMessageData;
use Illuminate\Cache\CacheManager;
use Throwable;

/**
 * Writes what the actor sends in a chat. A message with a key is written once, however often the browser sends it; sent
 * again with other words, the written one gets those.
 */
final readonly class OwnMessageSender
{
    /**
     * How long a message the browser sends again is known as sent.
     */
    private const int HOURS_REMEMBERED = 48;

    /**
     * How long one sending of a message holds its key, and how long the next one waits for it, in seconds.
     */
    private const int LOCK_SECONDS_LIMIT = 30;

    public function __construct(
        private CacheManager $cache,
        private CurrentActor $current,
        private InboxesApi $inboxes,
        private CommandBus $commands,
    ) {}

    /**
     * Writes the message, or takes its new words when it was written before.
     */
    public function send(WriteChatMessageRequest $request): void
    {
        foreach ($request->sendKey() as $key) {
            $sentKey = "chat-message-sent:{$this->current->actor()->actorId()}:{$request->inboxId()}:{$key}";

            $this->cache->lock("{$sentKey}:lock", self::LOCK_SECONDS_LIMIT)
                ->block(self::LOCK_SECONDS_LIMIT, fn () => $this->sendOnce($request, $sentKey));

            return;
        }

        $this->write($request);
    }

    /**
     * Writes the message unless its key was taken before, for a caller that holds the lock of the key.
     */
    private function sendOnce(WriteChatMessageRequest $request, string $sentKey): void
    {
        $until = now()->addHours(self::HOURS_REMEMBERED);

        if (! $this->cache->add($sentKey, true, $until)) {
            $this->changeWords($request, $sentKey);

            return;
        }

        try {
            $messageId = $this->write($request);
        } catch (Throwable $failure) {
            $this->cache->forget($sentKey);

            throw $failure;
        }

        $this->cache->put(self::idKey($sentKey), $messageId, $until);
        $this->cache->put(self::wordsKey($sentKey), $request->body(), $until);
    }

    /**
     * Gives the written message its new words; the words it was last sent with change nothing, so a late copy never puts
     * old ones back.
     */
    private function changeWords(WriteChatMessageRequest $request, string $sentKey): void
    {
        if ($this->cache->get(self::wordsKey($sentKey)) === $request->body()) {
            return;
        }

        /**
         * @var Option<string> $messageId
         */
        $messageId = Option::fromValue($this->cache->get(self::idKey($sentKey)));

        foreach ($messageId as $id) {
            $data = UpdateMessageData::new($request->body());

            $this->commands->dispatch(new UpdateMessageCommand($request->inboxId(), $id, $data));
            $this->cache->put(self::wordsKey($sentKey), $request->body(), now()->addHours(self::HOURS_REMEMBERED));
        }
    }

    /**
     * Writes the message in its chat and gives its id.
     */
    private function write(WriteChatMessageRequest $request): string
    {
        return $this->inboxes->send(
            $request->inboxId(),
            $request->body(),
            $request->repliesToMessageId(),
            files: $request->files(),
        )->id;
    }

    /**
     * Where the id of the written message is kept.
     */
    private static function idKey(string $sentKey): string
    {
        return "{$sentKey}:id";
    }

    /**
     * Where the words the message was last sent with are kept.
     */
    private static function wordsKey(string $sentKey): string
    {
        return "{$sentKey}:words";
    }
}
