<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Menus;

use App\Actors\Contracts\CurrentActor;
use App\Http\Navigation\Layout\Data\RecordMenuTargetData;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Chat\Exceptions\ChatUnavailable;
use Domain\Chat\Resolvers\ChatMessageResolver;
use Domain\Chat\Resolvers\ChatResolver;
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
        private readonly CurrentActor $actors,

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

        $chat = ChatResolver::one($record->inbox_id)->resolve();
        $chat->assertAttached($this->actors->actor());

        return new ChatMenuSubject($this->target->id);
    }
}
