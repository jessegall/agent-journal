<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use App\Engine\Drivers\Accounts\Enums\AccountProvider;
use Domain\Core\Agents\Data\CreateAgentData;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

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
            'command' => [
                'required',
                'in:claude,codex',
            ],
            'name' => [
                'required',
                'string',
                'max:120',
            ],
            'model' => [
                'required',
                'string',
                'max:64',
            ],
            'effort' => [
                'required',
                'string',
                'max:16',
            ],
            'token_digest' => [
                'required',
                'regex:/^[0-9a-f]{64}$/',
            ],
        ];
    }

    /**
     * The program the terminal runs, whose local account the agent runs on.
     */
    public function provider(): AccountProvider
    {
        return $this->enum('command', AccountProvider::class) ?? throw new NotFoundHttpException();
    }

    /**
     * A new id for the user's local account, used only when they have none yet.
     */
    public function newLocalAccountId(): string
    {
        return (string) Str::ulid();
    }

    /**
     * The new agent's name, driver, model and effort.
     */
    public function agent(): CreateAgentData
    {
        $driver = $this->string('command')->append('.terminal')->toString();

        $name = $this->string('name')->toString();
        $model = $this->string('model')->toString();
        $effort = $this->string('effort')->toString();

        return new CreateAgentData($name, $driver, $model, $effort);
    }

    /**
     * The hash of the token the chat's hooks and tools call with.
     */
    public function tokenHash(): string
    {
        return $this->string('token_digest')->toString();
    }
}
