<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use Domain\Core\Inboxes\Enums\Reaction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A reaction to toggle on a chat message.
 */
final class ToggleChatReactionRequest extends FormRequest
{
    /**
     * The rules the reaction follows.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'reaction' => [
                'required',
                Rule::enum(Reaction::class),
            ],
        ];
    }

    /**
     * The reaction to toggle.
     */
    public function reaction(): Reaction
    {
        $emoji = $this->string('reaction')->toString();

        return Reaction::from($emoji);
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
