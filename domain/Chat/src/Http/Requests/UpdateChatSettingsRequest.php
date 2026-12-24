<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use App\Engine\Options\Option;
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
            'letsSubagentsReadOutside' => ['required_without:notifiesWhenBehind', 'boolean'],
            'notifiesWhenBehind' => ['boolean'],
        ];
    }

    /**
     * Whether the subagents of the chat may read outside their folder; none when that was not changed.
     *
     * @return Option<bool>
     */
    public function letsSubagentsReadOutside(): Option
    {
        return $this->sentSwitch('letsSubagentsReadOutside');
    }

    /**
     * Whether the agent of the chat hears that its copy is behind; none when that was not changed.
     *
     * @return Option<bool>
     */
    public function notifiesWhenBehind(): Option
    {
        return $this->sentSwitch('notifiesWhenBehind');
    }

    /**
     * The switch as it was sent; none when it was not.
     *
     * @param  string  $name
     * @return Option<bool>
     */
    private function sentSwitch(string $name): Option
    {
        return Option::when($this->has($name), fn (): bool => $this->boolean($name));
    }
}
