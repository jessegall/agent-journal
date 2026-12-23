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
        return ['letsSubagentsReadOutside' => ['required', 'boolean']];
    }

    /**
     * Whether the subagents of the chat may read outside their folder.
     */
    public function letsSubagentsReadOutside(): bool
    {
        return $this->boolean('letsSubagentsReadOutside');
    }
}
