<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use App\Engine\Options\Option;
use App\Http\Requests\Concerns\ParsesOptionalInput;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The name and project from the address of the page that starts a chat.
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
     * The address holds nothing to validate.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
