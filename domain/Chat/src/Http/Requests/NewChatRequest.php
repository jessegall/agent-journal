<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use App\Engine\Options\Option;
use Illuminate\Container\Attributes\Scoped;

/**
 * The name and project from the address of the page that starts a chat.
 */
#[Scoped]
final class NewChatRequest extends ChatRequest
{
    private const string NAME = 'name';

    private const string PROJECT = 'project';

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
     * Whether the address names nothing, such as a project or a name.
     */
    public function isBare(): bool
    {
        return $this->query->count() === 0;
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
}
