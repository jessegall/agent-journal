<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Providers;

use App\Engine\Domains\Concerns\ComparesInstances;
use App\Engine\Domains\Contracts\InstanceComparator;
use App\Engine\Drivers\Accounts\Casts\AccountProviderCast;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Drivers\Contracts\NativeDriver;
use App\Engine\Drivers\Contracts\ProviderHookProtocol;
use App\Engine\Drivers\Contracts\RelayDriver;
use App\Engine\Drivers\Contracts\TerminalDriver;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Drivers\Enums\DeliveryMethod;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Container\Container;
use Illuminate\Contracts\Database\Eloquent\Castable;
use Override;

/**
 * Whose login an account holds: a provider's driver, its login file and where its driver reads it. Each provider
 * extends it and is stored by its KEY.
 */
abstract readonly class AccountProvider implements Castable, InstanceComparator
{
    use ComparesInstances;

    /**
     * @param  array<int, mixed>  $arguments
     * @return AccountProviderCast
     */
    #[Override]
    public static function castUsing(array $arguments): AccountProviderCast
    {
        return Container::getInstance()->make(AccountProviderCast::class);
    }

    /**
     * The value the provider is stored under.
     */
    abstract public function key(): string;

    /**
     * The command that starts the driver in its agent image.
     */
    public function executableName(): string
    {
        return $this->key();
    }

    /**
     * The address of the script its maker gives to install the driver on a machine that lacks it.
     */
    abstract public function installerAddress(): string;

    /**
     * The provider's name as the journal shows it.
     */
    abstract public function label(): string;

    /**
     * How the provider's drivers are shown: its name and its product mark.
     */
    abstract public function mark(): DriverMarkData;

    /**
     * Every driver that runs the provider's driver, one for each way it runs.
     *
     * @return non-empty-list<class-string<Driver>>
     */
    abstract public function drivers(): array;

    /**
     * What a call of each tool of the provider's driver did, in words, by tool name: Bash is Ran a command.
     *
     * @return array<string, string>
     */
    abstract public function toolLabels(): array;

    /**
     * The tools whose few words are shown beside what they did, as those words are no secret: what was searched on
     * the web, or which page was read.
     *
     * @return list<string>
     */
    abstract public function toolsWithPublicDetail(): array;

    /**
     * The hooks the provider's driver reports.
     *
     * @return class-string<ProviderHookProtocol>
     */
    abstract public function hookProtocol(): string;

    /**
     * The driver an agent on the provider runs on.
     *
     * @return class-string<Driver>
     */
    abstract public function agentDriver(): string;

    /**
     * The driver an agent in a terminal on the user's machine runs on.
     *
     * @return class-string<TerminalDriver>
     */
    abstract public function terminalDriver(): string;

    /**
     * The driver an agent on the user's machine runs on, started by the terminal of its parent.
     *
     * @return class-string<RelayDriver>
     */
    abstract public function relayDriver(): string;

    /**
     * The driver of a native agent, which the provider's program starts inside the driver of its parent.
     *
     * @return class-string<NativeDriver>
     */
    abstract public function nativeDriver(): string;

    /**
     * The ways a waiting message can reach the provider's driver in a terminal, the default first.
     *
     * @return non-empty-list<DeliveryMethod>
     */
    public function deliveryMethods(): array
    {
        return $this->terminalDriver()::deliveryMethods();
    }

    /**
     * How a user signs in, and the files its login stands in.
     */
    abstract public function signIn(): ProviderSignIn;

    /**
     * The files and folders it works with.
     */
    abstract public function files(): ProviderFiles;

    /**
     * Its models, how hard each can think and how much it remembers.
     */
    abstract public function models(): ProviderModels;

    /**
     * The provider's model of the name; refused when the provider runs no model of that name.
     */
    final public function modelOf(string $name): DriverModel
    {
        return $this->models()->modelOf($name);
    }

    /**
     * The provider's effort of the name; refused when the provider has no effort of that name.
     */
    final public function effortOf(string $name): DriverEffort
    {
        return $this->models()->effortOf($name);
    }

    /**
     * The provider's model of the name; none when it runs no model of that name.
     *
     * @param  string  $name
     * @return Option<DriverModel>
     */
    final public function findModel(string $name): Option
    {
        return $this->models()->find($name);
    }

    /**
     * The flag that starts the driver without its permission prompts, as a terminal on a user's machine gives it; none
     * for a driver that cannot leave them out, whose start screen then offers no such choice.
     *
     * @return Option<string>
     */
    abstract public function skipPermissionsFlag(): Option;

    /**
     * The sorts of tools the program refuses without a terminal and without skipped permission questions.
     *
     * @return list<ToolType>
     */
    public function toolsRefusedWithoutTerminal(): array
    {
        return [ToolType::Write, ToolType::Shell, ToolType::Web];
    }

    /**
     * The flag the driver starts with when the user chose to skip its permission prompts; none when they kept them, or
     * the driver cannot leave them out.
     *
     * @param  bool  $skipsPermissions
     * @return Option<string>
     */
    public function skipFlagWhen(bool $skipsPermissions): Option
    {
        return $this->skipPermissionsFlag()->filter(static fn (): bool => $skipsPermissions);
    }

    /**
     * The one flag that starts the driver without its own tools that open web pages, as a terminal on a user's machine
     * gives it.
     */
    abstract public function withoutWebFlag(): string;

    /**
     * The flag the driver starts with when its agent is kept from the web; none when it opens web pages.
     *
     * @param  bool  $opensWeb
     * @return Option<string>
     */
    public function webFlagWhen(bool $opensWeb): Option
    {
        return Option::when(! $opensWeb, $this->withoutWebFlag());
    }

    /**
     * What an agent has to do to get a long output of a tool whole; none for a program that lets it through by itself.
     *
     * @return Option<string>
     */
    public function longOutputWords(): Option
    {
        return new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function equals(InstanceComparator $other): bool
    {
        return $other instanceof self && $this->key() === $other->key();
    }
}
