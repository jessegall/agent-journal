<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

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
     * Whether the turn that runs without a terminal is to be stopped rather than waited for.
     */
    public function stopsTurn(): bool
    {
        return $this->boolean('stop');
    }
}
