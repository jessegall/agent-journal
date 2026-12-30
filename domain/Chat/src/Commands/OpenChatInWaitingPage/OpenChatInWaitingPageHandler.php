<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\OpenChatInWaitingPage;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Chat\Broadcasts\WaitingPageChatShown;
use Domain\Chat\Support\WaitingChatPages;
use Illuminate\Contracts\Events\Dispatcher;

#[Handles(OpenChatInWaitingPageCommand::class)]
final readonly class OpenChatInWaitingPageHandler extends CommandHandler
{
    public function __construct(private WaitingChatPages $pages, private Dispatcher $events) {}

    /**
     * Sends the chat's address to the page that waits for the project, and answers whether a page shows the chat: that
     * one, or one that waits for a new project and follows by itself.
     */
    public function handle(OpenChatInWaitingPageCommand $command): bool
    {
        if (! $this->pages->has($command->actorId, $command->projectId)) {
            return $this->pages->has($command->actorId, WaitingChatPages::NEW_PROJECT);
        }

        $href = route('chats.show', $command->inboxId);

        $this->events->dispatch(new WaitingPageChatShown($command->actorId, $command->projectId, $href));

        return true;
    }
}
