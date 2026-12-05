<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Menus;

use App\Http\Navigation\Layout\Data\RecordMenuTargetData;
use App\Http\Pages\Resolver;
use Domain\Chat\Exceptions\ChatUnavailable;
use Domain\Chat\Models\ChatMessage;
use Domain\Chat\Support\ChatCatalogue;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Reads the ordinary chat message a context menu was asked for, in a chat the viewer is attached to; a reaction, an
 * event, an editor chat's message or a message not shown yet is not found.
 *
 * @extends Resolver<ChatMenuSubject>
 */
final class ChatMenuSubjectResolver extends Resolver
{
    public function __construct(
        private readonly RecordMenuTargetData $target,
        private readonly ChatCatalogue $chats,
    ) {}

    /**
     * @throws ChatUnavailable
     * @throws NotFoundHttpException
     */
    public function resolve(): ChatMenuSubject
    {
        $row = ChatMessage::findForMessage($this->target->id);

        if ($row === null || ! $row->isOrdinaryMessage()) {
            throw new NotFoundHttpException();
        }

        $this->chats->attached($row->inbox_id);

        return new ChatMenuSubject($this->target->id);
    }
}
