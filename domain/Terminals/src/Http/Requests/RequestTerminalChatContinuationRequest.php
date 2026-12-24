<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use App\Engine\Options\Option;
use Illuminate\Container\Attributes\Scoped;

/**
 * A terminal asking to go on with an offline chat of its folder: the name of its machine, and the code it was given when
 * it starts again.
 */
#[Scoped]
final class RequestTerminalChatContinuationRequest extends TerminalChatRequest
{
    /**
     * The machine's name is required, the code is not.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'machine' => ['required', 'string', 'max:200'],
            'restart' => ['nullable', 'string', 'max:64'],
        ];
    }

    /**
     * The name of the machine the terminal runs on.
     */
    public function machine(): string
    {
        return $this->string('machine')->value();
    }

    /**
     * The code the terminal starts again with; none for one that is opened by its user.
     *
     * @return Option<string>
     */
    public function restartCode(): Option
    {
        return Option::fromValue($this->validated('restart'));
    }
}
