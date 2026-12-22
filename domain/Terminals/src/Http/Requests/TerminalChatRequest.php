<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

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
            ->forOwner($project->actorId)
            ->named($chatId)
            ->option()
            ->getOrThrow(new NotFoundHttpException());
    }
}
