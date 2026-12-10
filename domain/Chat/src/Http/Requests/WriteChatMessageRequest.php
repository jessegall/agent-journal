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
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['body' => [
            'required',
            'string',
        ]];
    }

    public function body(): string
    {
        return $this->string('body')->toString();
    }

    public function inboxId(): string
    {
        return (string) $this->route('inbox');
    }
}
