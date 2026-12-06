<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Menus;

use App\Http\Navigation\Layout\Data\RecordMenuTargetData;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Chat\Exceptions\ChatUnavailable;
use Domain\Chat\Resolvers\ChatMessageResolver;
use Domain\Chat\Support\ChatCatalogue;
use Illuminate\Container\Attributes\Scoped;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Reads the ordinary chat message a context menu was asked for, in a chat the viewer is attached to; a reaction, an
 * event, an editor chat's message or a message not shown yet is not found.
 *
 * @extends AbstractResolver<ChatMenuSubject>
 */
#[Scoped]
final class ChatMenuSubjectResolver extends AbstractResolver
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private readonly ChatMessageResolver $message,

        // ----------[ Dependencies ]----------

        private readonly RecordMenuTargetData $target,
        private readonly ChatCatalogue $chats,

    ) {}

    /**
     * @throws ChatUnavailable
     * @throws NotFoundHttpException
     */
    protected function resolveValue(): ChatMenuSubject
    {
        $found = $this->message->forMessage($this->target->id)->optional()->resolve();

        if ($found->isEmpty()) {
            throw new NotFoundHttpException();
        }

        $record = $found->get();

        if (! $record->isOrdinaryMessage()) {
            throw new NotFoundHttpException();
        }

        $this->chats->attached($record->inbox_id);

        return new ChatMenuSubject($this->target->id);
    }
}
