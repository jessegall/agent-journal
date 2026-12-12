<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Providers;

use App\Engine\Drivers\Accounts\Casts\AccountProviderCast;
use App\Engine\Drivers\Accounts\Data\AccountSignInData;
use App\Engine\Drivers\Accounts\Data\LoginChallengeData;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Data\DriverMarkData;
use Illuminate\Container\Container;
use Illuminate\Contracts\Database\Eloquent\Castable;
use PhpOption\Option;

/**
 * Whose login an account holds: a provider's program, its login file and where its program reads it. Each provider
 * extends it and is stored by its KEY.
 */
abstract readonly class AccountProvider implements Castable
{
    /**
     * The file a login's container finds the code the user pastes back in.
     */
    public const string LOGIN_CODE_FILE = '/journal-sign-in/code';

    /**
     * @param  array<int, mixed>  $arguments
     * @return AccountProviderCast
     */
    public static function castUsing(array $arguments): AccountProviderCast
    {
        return Container::getInstance()->make(AccountProviderCast::class);
    }

    /**
     * The value the provider is stored under.
     */
    abstract public function key(): string;

    /**
     * The provider's name as the journal shows it.
     */
    abstract public function label(): string;

    /**
     * How the provider's programs are shown: its name and its product mark.
     */
    abstract public function mark(): DriverMarkData;

    /**
     * The driver an agent on the provider runs on.
     *
     * @return class-string<Driver>
     */
    abstract public function agentDriver(): string;

    /**
     * The driver an agent in a terminal on the user's machine runs on.
     *
     * @return class-string<Driver>
     */
    abstract public function terminalDriver(): string;

    /**
     * The models an agent on the provider may run, the default first.
     *
     * @return list<string>
     */
    abstract public function models(): array;

    /**
     * How hard an agent on the provider may think, the default first.
     *
     * @return list<string>
     */
    abstract public function efforts(): array;

    /**
     * The ways a user signs in to the provider: its own login first, then its pasted secret.
     *
     * @return list<AccountSignInData>
     */
    abstract public function signIns(): array;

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
     * What the login asks the user to do, read from what it printed without its colours; none until it printed it.
     *
     * @return Option<LoginChallengeData>
     */
    abstract public function loginChallengeIn(string $output): Option;

    /**
     * The name of the provider's login file in an account's folder.
     */
    abstract public function loginFile(): string;

    /**
     * The text of the provider's login file for a pasted secret.
     */
    abstract public function loginFileContentsFor(string $secret): string;

    /**
     * Where the provider's program keeps its sessions' transcripts, which a later run resumes from.
     */
    abstract public function sessionsPathInContainer(): string;

    /**
     * Where the program reads its login inside its container.
     */
    abstract public function loginFilePathInContainer(): string;

    /**
     * The folder the provider's login writes its login file to, inside its image.
     */
    public function loginFolder(): string
    {
        return dirname($this->loginFilePathInContainer());
    }
}
