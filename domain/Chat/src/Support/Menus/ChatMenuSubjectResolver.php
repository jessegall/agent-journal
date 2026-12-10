<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Menus;

use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Http\Navigation\Layout\Data\RecordMenuTargetData;
use App\Messages\Models\Message;
use App\Deprecated\Records\Contracts\RecordRegistry;
use App\Deprecated\Records\Exceptions\RecordUnavailable;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\Resolver\AbstractResolver;
use Domain\Chat\Dtos\Support\AttachedChatSelection;
use Domain\Chat\Exceptions\ChatUnavailable;
use Domain\Chat\Http\Support\AttachedChatResolver;
use Domain\Chat\Models\ChatMessage;
use Illuminate\Container\Attributes\Scoped;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Reads the ordinary chat message a context menu was asked for, in a chat the viewer is attached to; a reaction, an
 * event, an editor chat's message or a message not shown yet is not found.
 *
 * @extends AbstractResolver<ChatMenuSubject>
 *
 * @deprecated
 */
#[Scoped]
final class ChatMenuSubjectResolver extends AbstractResolver
{
    public function __construct(

        private readonly RecordMenuTargetData $target,
        private readonly CurrentActor $actors,
        private readonly RecordRegistry $records,

    ) {}

    /**
     * @throws ChatUnavailable
     * @throws NotFoundHttpException
     * @throws RecordUnavailable
     */
    protected function resolveValue(): ChatMenuSubject
    {
        $message = $this->message();
        $selection = new AttachedChatSelection($this->actors->actor(), $message->inbox_id);
        $chat = AttachedChatResolver::of($selection)->resolve();
        $found = $chat->entryOfMessage($this->target->id);

        if ($found->filter(static fn (ChatMessage $record) => $record->isOrdinaryMessage())->isEmpty()) {
            throw new NotFoundHttpException();
        }

        return new ChatMenuSubject($this->target->id);
    }

    /**
     * The message the menu was asked for, as the viewer may read it.
     *
     * @throws NotFoundHttpException
     * @throws RecordUnavailable
     */
    private function message(): Message
    {
        $identity = new RecordIdentity(Message::linkType(), $this->target->id);
        $record = $this->records->requireReadable($identity);

        $isMessage = $record instanceof Message;

        if (! $isMessage) {
            throw new NotFoundHttpException();
        }

        return $record;
    }
}
