<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use Domain\Chat\Http\Requests\Concerns\ChecksChatInput;
use Illuminate\Container\Attributes\Scoped;

/**
 * The messages of a chat that were on the reader's screen.
 */
#[Scoped]
final class ReadChatMessagesRequest extends ChatRequest implements ChecksChatInput
{
    /**
     * The rules of the ids: at most a page of them.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'messages' => ['required', 'array', 'list', 'max:100'],
            'messages.*' => ['string', 'size:26'],
        ];
    }

    /**
     * The ids of the messages.
     *
     * @return list<string>
     */
    public function messageIds(): array
    {
        return array_values($this->array('messages'));
    }
}
