<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * A message written in a chat.
 */
final class WriteChatMessageRequest extends FormRequest
{
    /**
     * The rules the message's body follows.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['body' => [
            'required',
            'string',
        ]];
    }

    /**
     * The text of the message.
     */
    public function body(): string
    {
        return $this->string('body')->toString();
    }

    /**
     * The id of the inbox the message is written in.
     */
    public function inboxId(): string
    {
        return (string) $this->route('inbox');
    }
}
