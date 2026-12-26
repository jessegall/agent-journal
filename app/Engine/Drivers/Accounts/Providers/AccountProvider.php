<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Providers;

use App\Engine\Domains\Concerns\ComparesInstances;
use App\Engine\Domains\Contracts\InstanceComparator;
use App\Engine\Drivers\Accounts\Casts\AccountProviderCast;
use App\Engine\Drivers\Accounts\Data\LoginChallengeData;
use App\Engine\Drivers\Accounts\Dto\InstructionFileFormat;
use App\Engine\Drivers\Accounts\Exceptions\DriverSettingRefused;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Drivers\Contracts\NativeDriver;
use App\Engine\Drivers\Contracts\ProviderHookProtocol;
use App\Engine\Drivers\Contracts\RelayDriver;
use App\Engine\Drivers\Contracts\TerminalDriver;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Drivers\Enums\DeliveryMethod;
use App\Engine\Machine\Contracts\MachineFileSource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Container\Container;
use Illuminate\Contracts\Database\Eloquent\Castable;
use Override;
use SensitiveParameter;

/**
 * Whose login an account holds: a provider's driver, its login file and where its driver reads it. Each provider
 * extends it and is stored by its KEY.
 */
abstract readonly class AccountProvider implements Castable, InstanceComparator, MachineFileSource
{
    use ComparesInstances;

    /**
     * The file a login's container finds the code the user pastes back in.
     */
    public const string LOGIN_CODE_FILE = '/journal-sign-in/code';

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
     * The folder of the files the provider's agent image is built with.
     */
    abstract public function resourceFolder(): string;

    /**
     * The guide paths and copy rules this driver contributes to project copies.
     */
    public function projectGuidesFile(): string
    {
        return $this->terminalFolder()."/lib/project-guides/{$this->key()}.txt";
    }

    /**
     * The home folders this driver's tools need when working in local copies.
     *
     * @return list<string>
     */
    abstract public function homeCacheFolders(): array;

    /**
     * The folders in a run's own folder on the user's machine that its agent may open: where this driver saves its
     * output, and what it keeps there for it, such as its skills.
     *
     * @return list<string>
     */
    abstract public function openRunFolders(): array;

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
     * The models an agent on the provider may run, the default first.
     *
     * @return list<DriverModel>
     */
    abstract public function models(): array;

    /**
     * The command that prints the names of the models the driver in an image runs, one on each line; nothing for a
     * driver whose names always pick the newest version.
     *
     * @return list<string>
     */
    public function modelListCommand(): array
    {
        return [];
    }

    /**
     * The models its accounts can run on one line, such as Opus, Sonnet.
     */
    final public function modelLine(): string
    {
        $names = array_map(static fn (DriverModel $model): string => $model->label(), $this->models());

        return implode(', ', $names);
    }

    /**
     * How hard an agent on the provider may think, from the least to the most.
     *
     * @return list<DriverEffort>
     */
    abstract public function efforts(): array;

    /**
     * The effort an agent on the provider starts on when none is chosen.
     */
    abstract public function defaultEffort(): DriverEffort;

    /**
     * The provider's cheapest model, for a short job such as drafting a form.
     */
    abstract public function cheapestModel(): DriverModel;

    /**
     * The provider's model for work that needs judgement, such as leading the work or reviewing a change.
     */
    abstract public function strongModel(): DriverModel;

    /**
     * The provider's model for everyday work, such as finding something out.
     */
    abstract public function everydayModel(): DriverModel;

    /**
     * The least the provider's agent may think.
     */
    abstract public function lowestEffort(): DriverEffort;

    /**
     * The company that signs the user in, such as Anthropic.
     */
    abstract public function company(): string;

    /**
     * Whether the sign-in page opens by itself, as there is no code to copy first.
     */
    abstract public function opensSignInPage(): bool;

    /**
     * The command that runs the provider's own login in its image.
     *
     * @return list<string>
     */
    abstract public function loginCommand(): array;

    /**
     * Whether the user pastes a code back into the login.
     */
    abstract public function takesLoginCode(): bool;

    /**
     * The flag that starts the driver without its permission prompts, as a terminal on a user's machine gives it; none
     * for a driver that cannot leave them out, whose start screen then offers no such choice.
     *
     * @return Option<string>
     */
    abstract public function skipPermissionsFlag(): Option;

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
     * Whether its driver must be told at the start after how many tokens to compact, as it never says so in its hooks.
     */
    abstract public function needsCompactWindow(): bool;

    /**
     * After how many tokens its driver can compact the context of the model, the smallest first; nothing when that is not
     * known.
     *
     * @param  DriverModel  $model
     * @return list<int>
     */
    abstract public function compactWindows(DriverModel $model): array;

    /**
     * The size the driver works with for the chosen one: the largest it takes in place of one that is too large for the
     * model.
     */
    final public function fittingCompactWindow(DriverModel $model, int $chosen): int
    {
        $windows = $this->compactWindows($model);

        if ($windows === []) {
            return $chosen;
        }

        return min($chosen, max($windows));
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
     * What the login directs the user to do, read from what it printed without its colours; none until it printed it.
     *
     * @param  string  $output
     * @return Option<LoginChallengeData>
     */
    abstract public function loginChallengeIn(string $output): Option;

    /**
     * Whether the login's output says the driver refused the code the user pasted back.
     */
    abstract public function refusesCodeIn(string $output): bool;

    /**
     * The name of the provider's login file in an account's folder.
     */
    abstract public function loginFile(): string;

    /**
     * The instruction files the provider's driver reads at a project's root, and how it reads them.
     */
    abstract public function instructionFiles(): InstructionFileFormat;

    /**
     * The folders of a project the provider's driver finds the project's own skills in.
     *
     * @return list<string>
     */
    abstract public function skillFolders(): array;

    /**
     * The file of the login folder that says whom the login belongs to; the login file itself unless the provider says
     * otherwise.
     */
    public function accountNameFile(): string
    {
        return $this->loginFile();
    }

    /**
     * The name of whoever the account name file belongs to, such as their email; none when the file does not say.
     *
     * @param  string  $login
     * @return Option<string>
     */
    abstract public function accountNameIn(string $login): Option;

    /**
     * The login a finished sign-in leaves, from what its command printed or the login file it wrote; none without one.
     *
     * @param  string  $output
     * @param  Option<string>  $writtenLogin
     * @return Option<string>
     */
    abstract public function loginOf(string $output, Option $writtenLogin = new None()): Option;

    /**
     * The long-lived token in the login, with which the driver signs in on a machine that does not hold the login; none
     * for a login without one.
     *
     * @param  string  $login
     * @return Option<string>
     */
    public function setupTokenIn(#[SensitiveParameter] string $login): Option
    {
        return None::create();
    }

    /**
     * Where the provider's driver keeps its sessions' transcripts, which a later run resumes from.
     */
    abstract public function sessionsPathInContainer(): string;

    /**
     * Where the driver reads its login inside its container.
     */
    abstract public function loginFilePathInContainer(): string;

    /**
     * The names of the provider's models, the default first.
     *
     * @return list<string>
     */
    public function modelKeys(): array
    {
        return array_map(static fn (DriverModel $model): string => $model->key(), $this->models());
    }

    /**
     * The names of the provider's efforts, from the least to the most.
     *
     * @return list<string>
     */
    public function effortKeys(): array
    {
        return array_map(static fn (DriverEffort $effort): string => $effort->key(), $this->efforts());
    }

    /**
     * What the model of the name is called; the name itself for a model the provider no longer has.
     */
    final public function modelLabel(string $name): string
    {
        return $this->findModel($name)->map(static fn (DriverModel $model): string => $model->label())->getOrElse($name);
    }

    /**
     * What the effort of the name is called; the name itself for an effort the provider no longer has.
     */
    final public function effortLabel(string $name): string
    {
        $effort = array_find($this->efforts(), static fn (DriverEffort $known): bool => $known->key() === $name);

        return $effort?->label() ?? $name;
    }

    /**
     * The provider's model of the name; refused when the provider runs no model of that name.
     */
    public function modelOf(string $name): DriverModel
    {
        return $this->findModel($name)->getOrThrow(DriverSettingRefused::modelUnknown($this->key(), $name));
    }

    /**
     * The provider's model of the name; none when it runs no model of that name.
     *
     * @param  string  $name
     * @return Option<DriverModel>
     */
    public function findModel(string $name): Option
    {
        return Option::fromValue(
            array_find($this->models(), static fn (DriverModel $known): bool => $known->key() === $name),
        );
    }

    /**
     * The name the model has today: that of the newest of its family for an earlier one, and the name itself for a model
     * the provider does not offer.
     */
    public function currentNameOf(string $name): string
    {
        return $this->findModel($name)->map(static fn (DriverModel $model): string => $model->key())->getOrElse($name);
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
     * The provider's model a driver reports to run on; none for one the provider does not offer.
     *
     * @param  string  $reported
     * @return Option<DriverModel>
     */
    public function modelReportedAs(string $reported): Option
    {
        return $this->findModel($reported);
    }

    /**
     * The effort a driver of the provider reports itself on; none when the provider does not know it.
     *
     * @param  string  $reported
     * @return Option<DriverEffort>
     */
    public function effortReportedAs(string $reported): Option
    {
        $isReported = static fn (DriverEffort $known): bool => $known->key() === $reported;

        return Option::fromValue(array_find($this->efforts(), $isReported));
    }

    /**
     * The provider's effort of the name; refused when the provider has no effort of that name.
     */
    public function effortOf(string $name): DriverEffort
    {
        return $this->effortReportedAs($name)->getOrThrow(DriverSettingRefused::effortUnknown($this->key(), $name));
    }

    /**
     * The folder the provider's login writes its login file to, inside its image.
     */
    public function loginFolder(): string
    {
        return dirname($this->loginFilePathInContainer());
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
