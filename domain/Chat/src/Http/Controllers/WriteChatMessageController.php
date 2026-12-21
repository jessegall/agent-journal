<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Engine\Actors\CurrentActor;
use Domain\Chat\Http\Requests\WriteChatMessageRequest;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Throwable;

/**
 * Writes a message in a chat as the current actor; an agent in the chat answers on its own.
 */
final readonly class WriteChatMessageController
{
    /**
     * How long a message the browser sends again is known as sent.
     */
    private const int HOURS_REMEMBERED = 48;

    public function __construct(
        private Repository $cache,
        private CurrentActor $current,
        private InboxesApi $inboxes,
        private Redirector $redirect,
    ) {}

    /**
     * Writes the actor's message in the chat's inbox and goes back.
     */
    public function __invoke(WriteChatMessageRequest $request): RedirectResponse
    {
        $sentKey = $request->sendKey()->map(
            fn (string $key): string => "chat-message-sent:{$this->current->actor()->actorId()}:{$request->inboxId()}:{$key}",
        );

        foreach ($sentKey as $key) {
            if (! $this->cache->add($key, true, now()->addHours(self::HOURS_REMEMBERED))) {
                return $this->redirect->back();
            }
        }

        try {
            $this->write($request);
        } catch (Throwable $failure) {
            $sentKey->forAll($this->cache->forget(...));

            throw $failure;
        }

        return $this->redirect->back();
    }

    /**
     * @return void
     */
    private function write(WriteChatMessageRequest $request): void
    {
        $this->inboxes->send(
            $request->inboxId(),
            $request->body(),
            $request->repliesToMessageId(),
            files: $request->files(),
        );
    }
}
