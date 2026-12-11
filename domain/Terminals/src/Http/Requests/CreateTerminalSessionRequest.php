<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use Domain\Agents\Data\CreateAgentData;

/**
 * A new chat started in a linked folder: the program, the chat's name, its model and the hash of the token its hooks
 * and tools will call with.
 */
final class CreateTerminalSessionRequest extends TerminalRequest
{
    /**
     * The program and the token's hash are required; the model names what the program runs.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'command' => ['required', 'in:claude,codex'],
            'name' => ['required', 'string', 'max:120'],
            'model' => ['required', 'string', 'max:64'],
            'token_digest' => ['required', 'regex:/^[0-9a-f]{64}$/'],
        ];
    }

    /**
     * The agent the chat runs as, on the program's terminal driver.
     */
    public function agent(): CreateAgentData
    {
        $driver = $this->string('command')->append('.terminal')->toString();

        return new CreateAgentData($this->string('name')->toString(), $driver, $this->string('model')->toString());
    }

    /**
     * The hash of the token the chat's hooks and tools call with.
     */
    public function tokenHash(): string
    {
        return $this->string('token_digest')->toString();
    }
}
