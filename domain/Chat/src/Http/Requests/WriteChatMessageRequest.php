<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use PhpOption\Option;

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
        return [
            'body' => [
                'required',
                'string',
            ],
            'answersMessageId' => [
                'nullable',
                'string',
                'size:26',
            ],
        ];
    }

    /**
     * The text of the message.
     */
    public function body(): string
    {
        return $this->string('body')->toString();
    }

    /**
     * The message the new one answers; none for a message that answers nothing.
     *
     * @return Option<string>
     */
    public function answersMessageId(): Option
    {
        $messageId = $this->string('answersMessageId')->toString();

        return Option::fromValue($messageId, '');
    }

    /**
     * The id of the inbox the message is written in.
     */
    public function inboxId(): string
    {
        return (string) $this->route('inbox');
    }
}
