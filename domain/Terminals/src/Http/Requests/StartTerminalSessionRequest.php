<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\Option;
use App\Http\Requests\Concerns\ParsesOptionalInput;
use Domain\Terminals\Data\CreateTerminalChatData;
use Domain\Terminals\Data\TerminalAgentData;
use Domain\Terminals\Dto\StartSelection;
use Domain\Terminals\Http\Requests\Concerns\ParsesTypingSupport;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * A new chat started in a linked folder: the program, the chat's name, its model and the hash of the token its hooks
 * and tools will call with.
 */
final class StartTerminalSessionRequest extends TerminalRequest
{
    use ParsesOptionalInput;
    use ParsesTypingSupport;

    /**
     * The program and the token's hash are required; the model names what the program runs.
     *
     * @param  AccountProviderRegistry  $providers
     * @return array<string, list<mixed>>
     */
    public function rules(AccountProviderRegistry $providers): array
    {
        return [
            'command' => [
                'required',
                Rule::in($providers->keys()),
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
            'account' => [
                'nullable',
                'string',
                'max:64',
            ],
            'start' => [
                'required',
                'string',
                'max:64',
                'regex:/^[0-9a-z]+$/',
            ],
        ];
    }

    /**
     * The id of the account chosen on the start screen; none for the program's login on the machine, and none when the
     * program cannot sign in with an account the journal holds.
     *
     * @param  AccountProvider  $provider
     * @return Option<string>
     */
    public function chosenAccountId(AccountProvider $provider): Option
    {
        $isHeldUsable = $provider->terminalDriver()::signsInWithHeldAccounts();

        return $this->optionalString('account')
            ->filter(static fn (string $id): bool => $id !== 'local')
            ->filter(static fn (): bool => $isHeldUsable);
    }

    /**
     * The key of the provider whose program the terminal runs, and whose local account the agent runs on.
     */
    public function providerKey(): string
    {
        return $this->string('command')->toString();
    }

    /**
     * The chat's start code, which the launcher sends again when it retries the same start, what was chosen on the tabs
     * of the start screen, whether the program skips its permission questions and whether the terminal can type into it.
     */
    public function chat(): CreateTerminalChatData
    {
        return CreateTerminalChatData::from([
            'startCode' => $this->string('start')->toString(),
            'tabChoices' => StartSelection::tabChoicesIn($this->all()),
            'skipsPermissions' => $this->string('skip')->toString() === 'on',
            'canType' => $this->canType(),
        ]);
    }

    /**
     * A new id for the user's local account, used only when they have none yet.
     */
    public function newLocalAccountId(): string
    {
        return (string) Str::ulid();
    }

    /**
     * The new agent's name, model and effort, on the provider's terminal driver.
     */
    public function agent(AccountProvider $provider): TerminalAgentData
    {
        $driver = $provider->terminalDriver();
        $name = $this->string('name')->toString();
        $model = $this->string('model')->toString();
        $effort = $this->string('effort')->toString();

        return TerminalAgentData::from(['name' => $name, 'driver' => $driver, 'model' => $model, 'effort' => $effort]);
    }

    /**
     * The hash of the token the chat's hooks and tools call with.
     */
    public function tokenHash(): string
    {
        return $this->string('token_digest')->toString();
    }
}
