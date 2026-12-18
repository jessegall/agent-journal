<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use App\Engine\Options\Option;
use App\Http\Requests\Concerns\ParsesOptionalInput;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The address of the page that starts a chat: the project it was opened for.
 */
final class NewChatRequest extends FormRequest
{
    use ParsesOptionalInput;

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
     * The address holds nothing to validate.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
