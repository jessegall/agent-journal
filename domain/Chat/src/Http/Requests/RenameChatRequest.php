<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * The new name of a chat.
 */
#[Scoped]
final class RenameChatRequest extends ChatRequest
{
    /**
     * The rules the name follows.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['label' => ['required', 'string', 'max:120']];
    }

    /**
     * The name to give the chat.
     */
    public function label(): string
    {
        return $this->string('label')->toString();
    }

    /**
     * The id of the chat.
     */
    public function inboxId(): string
    {
        return (string) $this->route('inbox');
    }
}
