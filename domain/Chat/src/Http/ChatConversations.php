<?php

declare(strict_types=1);

namespace Domain\Chat\Http;

use App\Engine\Actors\Contracts\CurrentActor;
use Domain\Chat\Contracts;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Policies\ChatPolicy;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Container\Container;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Makes the conversation of a chat named by its inbox, one for each viewer and chat of a request.
 */
#[Scoped]
final class ChatConversations implements Contracts\ChatConversations
{
    /**
     * @var array<string, Conversation>
     */
    private array $conversations = [];

    public function __construct(
        private readonly CurrentActor $current,
        private readonly ChatPolicy $policy,
        private readonly ChatRequest $request,
        private readonly Container $container,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function of(string $inboxId): Conversation
    {
        $viewerId = $this->current->actor()->actorId();

        return $this->conversations["{$viewerId}:{$inboxId}"] ??= $this->made($inboxId);
    }

    /**
     * The conversation of a chat the viewer may see, at the place in it the request names.
     */
    private function made(string $inboxId): Conversation
    {
        $inbox = $this->policy->visibleInbox($inboxId)->getOrThrow(new NotFoundHttpException());

        $chat = new OpenChat(
            $inbox,
            $this->request->isOpening(),
            $this->request->changeCursorOf($inbox->id),
            $this->request->entryCursor(),
            $this->request->openedMessageId(),
        );

        return $this->container->make(Conversation::class, ['chat' => $chat]);
    }
}
