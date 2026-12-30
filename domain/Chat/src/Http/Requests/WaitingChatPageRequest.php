<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use App\Engine\Options\Option;
use App\Http\Requests\Concerns\ParsesOptionalInput;
use Domain\Chat\Support\WaitingChatPages;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The request of a new chat's page about its wait for a chat from the viewer's terminal.
 */
#[Scoped]
class WaitingChatPageRequest extends FormRequest
{
    use ParsesOptionalInput;

    /**
     * The project waited for, or what stands for a new one.
     */
    public function projectId(): string
    {
        return $this->optionalString('project')->getOrElse(WaitingChatPages::NEW_PROJECT);
    }

    /**
     * When the command the page shows ends; none for a command without an end.
     *
     * @return Option<string>
     */
    public function commandEnd(): Option
    {
        return $this->optionalString('until');
    }

    /**
     * The project is an id and the end a time.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'project' => ['nullable', 'ulid'],
            'until' => ['nullable', 'date'],
        ];
    }
}
