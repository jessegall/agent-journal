<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use App\Engine\Actors\CurrentActor;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\MessageFilters;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A change of a message by the one who wrote it; anyone else is refused.
 */
#[Scoped]
final class OwnMessageRequest extends FormRequest
{
    /**
     * Whether the viewer wrote the message.
     */
    public function authorize(InboxesApi $inboxes, CurrentActor $current): bool
    {
        $filters = MessageFilters::inInbox($this->inboxId())->only([$this->messageId()]);

        return $inboxes->messageHeaders($filters)->contains(
            static fn (MessageHeader $message): bool => $message->actorId === $current->actor()->actorId(),
        );
    }

    /**
     * The rules the new text follows; none for a message that is deleted.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['body' => [$this->isMethod('patch') ? 'required' : 'exclude', 'string']];
    }

    /**
     * The new text of the message.
     */
    public function body(): string
    {
        return $this->string('body')->toString();
    }

    /**
     * The id of the chat.
     */
    public function inboxId(): string
    {
        return (string) $this->route('inbox');
    }

    /**
     * The id of the message.
     */
    public function messageId(): string
    {
        return (string) $this->route('message');
    }
}
