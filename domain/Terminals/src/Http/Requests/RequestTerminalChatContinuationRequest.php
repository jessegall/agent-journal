<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use App\Engine\Options\Option;
use Illuminate\Container\Attributes\Scoped;

/**
 * A terminal asking to go on with an offline chat of its folder, with the name of its machine.
 */
#[Scoped]
final class RequestTerminalChatContinuationRequest extends TerminalChatRequest
{
    /**
     * The machine's name is required.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'machine' => ['required', 'string', 'max:200'],
            'stop' => ['nullable', 'boolean'],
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
     * The code its own terminal starts again with; none for one that is opened by its user.
     *
     * @return Option<string>
     */
    public function restartCode(): Option
    {
        return Option::fromValue($this->validated('restart'));
    }

    /**
     * Whether the turn that runs without a terminal is to be stopped rather than waited for.
     */
    public function stopsTurn(): bool
    {
        return $this->boolean('stop');
    }
}
