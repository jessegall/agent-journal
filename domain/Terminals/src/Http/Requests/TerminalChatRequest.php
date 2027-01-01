<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use Domain\Core\Agents\InboxSubject;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Container\Attributes\Scoped;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * A request about one terminal chat, sent with a linked folder's key: the chat must be one of that folder's project and
 * its owner.
 */
#[Scoped]
class TerminalChatRequest extends TerminalRequest
{
    /**
     * The route value that names the chat.
     */
    protected const string PARAMETER = 'chat';

    /**
     * The chat the address names by its own id or its inbox's, among those of the folder's project and owner; not found
     * otherwise.
     */
    public function chat(): TerminalChat
    {
        $project = $this->project();
        $chatId = (string) $this->route(self::PARAMETER);

        return TerminalChat::query()
            ->forProject($project->id)
            ->forOwner($project->keyUser())
            ->named($chatId, $this->inboxIdNamed($chatId))
            ->option()
            ->getOrThrow(new NotFoundHttpException());
    }

    /**
     * The inbox the id names: that of an earlier run of the chat, or else its own.
     */
    private function inboxIdNamed(string $id): string
    {
        return $this->container->make(DriverRunStore::class)->findById($id)
            ->flatMap(static fn (DriverRunContract $run): Option => InboxSubject::inboxIdOf($run->subject))
            ->getOrElse($id);
    }
}
