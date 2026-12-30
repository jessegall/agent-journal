<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\Option;
use App\Http\Requests\Concerns\ParsesOptionalInput;
use Domain\Machines\Contracts\MachineContract;
use Domain\Machines\Contracts\MachinesApi;
use Domain\Machines\MachineFilters;
use Domain\Terminals\Data\CreateTerminalChatData;
use Domain\Terminals\Data\TerminalAgentData;
use Domain\Terminals\Dto\StartSelection;
use Domain\Terminals\Enums\PermissionSkip;
use Domain\Terminals\Enums\StartFolder;
use Domain\Terminals\Http\Requests\Concerns\ParsesTypingSupport;
use Domain\Terminals\Support\TerminalSecret;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Validation\Rule;

/**
 * A new chat started in a linked folder: the driver, the chat's name, its model and the hash of the token its hooks
 * and tools will call with.
 */
#[Scoped]
final class StartTerminalSessionRequest extends TerminalRequest
{
    use ParsesOptionalInput;
    use ParsesTypingSupport;

    /**
     * The driver and the token's hash are required; the model names what the driver runs.
     *
     * @param  AccountProviderRegistry  $providers
     * @return array<string, list<mixed>>
     */
    public function rules(AccountProviderRegistry $providers): array
    {
        return [
            'command' => ['required', Rule::in($providers->keys())],
            'name' => ['required', 'string', 'max:120'],
            'model' => ['required', 'string', 'max:64'],
            'effort' => ['required', 'string', 'max:16'],
            'token_digest' => ['required', 'regex:/^[0-9a-f]{64}$/'],
            'account' => ['nullable', 'string', 'max:64'],
            'start' => ['required', 'string', 'max:64', 'regex:/^[0-9a-z]+$/'],
        ];
    }

    /**
     * The id of the account chosen on the start screen; none for the driver's login on the machine, and none when the
     * driver cannot sign in with an account the journal holds.
     *
     * @param  AccountProvider  $provider
     * @return Option<string>
     */
    public function chosenAccountId(AccountProvider $provider): Option
    {
        $isHeldUsable = $provider->terminalDriver()::signsInWithHeldAccounts();

        return $this->optionalString('account')
            ->filter(static fn (string $id): bool => $id !== StartSelection::MACHINE_LOGIN)
            ->filter(static fn (): bool => $isHeldUsable);
    }

    /**
     * The key of the provider whose driver the terminal runs, and whose local account the agent runs on.
     */
    public function providerKey(): string
    {
        return $this->string('command')->toString();
    }

    /**
     * The chat's start code, which the launcher sends again when it retries the same start, what was chosen on the tabs
     * of the start screen, whether the driver skips its permission questions, whether the terminal can type into
     * it and whether the agent works in a copy of the folder.
     */
    public function chat(): CreateTerminalChatData
    {
        return CreateTerminalChatData::new(
            $this->string('start')->toString(),
            StartSelection::tabChoicesIn($this->all()),
            $this->string('skip')->toString() === PermissionSkip::On->value,
            $this->canType(),
            isInCopy: $this->string('folder')->toString() === StartFolder::Copy->value,
        );
    }

    /**
     * The new agent's name, model and effort.
     */
    public function agent(): TerminalAgentData
    {
        $name = $this->string('name')->toString();
        $model = $this->string('model')->toString();
        $effort = $this->string('effort')->toString();

        return TerminalAgentData::new($name, $model, $effort);
    }

    /**
     * The hash of the token the chat's hooks and tools call with.
     */
    public function tokenHash(): string
    {
        return $this->string('token_digest')->toString();
    }

    /**
     * The terminal's execution host, when it supplies a connected machine's key for the same owner.
     *
     * @return Option<string>
     */
    public function executionHost(): Option
    {
        $key = Option::fromValue($this->header('Journal-Machine'));

        return $key->filter(static fn (string $key): bool => preg_match('/\A[a-f0-9]{64}\z/', $key) === 1)
            ->flatMap($this->machineFor(...))->map(static fn (MachineContract $machine): string => $machine->id);
    }

    /**
     * The connected machine of this project's owner that has the given key.
     *
     * @param  string  $key
     * @return Option<MachineContract>
     */
    private function machineFor(#[\SensitiveParameter] string $key): Option
    {
        $digest = TerminalSecret::digestOf($key);

        $filters = MachineFilters::forUser($this->ownerId())->connected()->withKeyDigest($digest);

        return $this->container->make(MachinesApi::class)->findFirst($filters);
    }
}
