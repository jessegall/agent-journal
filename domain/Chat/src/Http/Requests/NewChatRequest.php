<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use App\Engine\Options\Option;
use App\Http\Requests\Concerns\ParsesOptionalInput;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The address of the page that starts a chat: the project it was opened for, and whether it waits on a chat started elsewhere.
 */
#[Scoped]
final class NewChatRequest extends FormRequest
{
    use ParsesOptionalInput;

    /**
     * The name.
     */
    private const string NAME = 'name';

    /**
     * The project.
     */
    private const string PROJECT = 'project';

    /**
     * Whether the page waits on a chat started elsewhere.
     */
    private const string CONNECTING = 'connecting';

    /**
     * The project the page was opened for; none when the address names none.
     *
     * @return Option<string>
     */
    public function requestedProject(): Option
    {
        return $this->optionalString(self::PROJECT);
    }

    /**
     * The name the address gives the chat; none when it gives none.
     *
     * @return Option<string>
     */
    public function requestedName(): Option
    {
        return $this->optionalString(self::NAME);
    }

    /**
     * Whether the page waits on the chat a local start opens from a terminal.
     */
    public function isConnecting(): bool
    {
        return $this->boolean(self::CONNECTING);
    }

    /**
     * The address of the same page while it waits on that chat.
     */
    public function connectingAddress(): string
    {
        return route('chats.new', [
            ...$this->query(),
            self::CONNECTING => 1,
        ], absolute: false);
    }

    /**
     * The address holds nothing to validate.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
