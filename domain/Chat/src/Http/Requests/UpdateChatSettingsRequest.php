<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use Domain\Chat\Http\Requests\Concerns\ChecksChatInput;
use Illuminate\Container\Attributes\Scoped;

/**
 * A change to the settings of a chat.
 */
#[Scoped]
final class UpdateChatSettingsRequest extends ChatRequest implements ChecksChatInput
{
    /**
     * The rules of the settings.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'letsReadOutside' => ['required_without:notifiesWhenBehind', 'boolean'],
            'notifiesWhenBehind' => ['boolean'],
        ];
    }

    /**
     * Whether the request changes where the child agents of the chat may read.
     */
    public function changesReach(): bool
    {
        return $this->has('letsReadOutside');
    }

    /**
     * Whether the child agents of the chat may read outside their folder.
     */
    public function letsReadOutside(): bool
    {
        return $this->boolean('letsReadOutside');
    }

    /**
     * Whether the request changes the notices that a copy is behind.
     */
    public function changesNotices(): bool
    {
        return $this->has('notifiesWhenBehind');
    }

    /**
     * Whether the agent of the chat gets a notice when its copy is behind.
     */
    public function notifiesWhenBehind(): bool
    {
        return $this->boolean('notifiesWhenBehind');
    }
}
