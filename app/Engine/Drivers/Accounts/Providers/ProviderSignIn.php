<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Providers;

use App\Engine\Drivers\Accounts\Data\LoginChallengeData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use SensitiveParameter;

/**
 * How a user signs in to a provider, and the files its login stands in.
 */
abstract readonly class ProviderSignIn
{
    /**
     * The file a login's container finds the code the user pastes back in.
     */
    public const string LOGIN_CODE_FILE = '/journal-sign-in/code';

    /**
     * The company that signs the user in, such as Anthropic.
     */
    abstract public function company(): string;

    /**
     * Whether the sign-in page opens by itself, as there is no code to copy first.
     */
    abstract public function opensPage(): bool;

    /**
     * The command that runs the provider's own login in its image.
     *
     * @return list<string>
     */
    abstract public function loginCommand(): array;

    /**
     * Whether the user pastes a code back into the login.
     */
    abstract public function takesCode(): bool;

    /**
     * What the login directs the user to do, read from what it printed without its colours; none until it printed it.
     *
     * @param  string  $output
     * @return Option<LoginChallengeData>
     */
    abstract public function challengeIn(string $output): Option;

    /**
     * Whether the login's output says the driver refused the code the user pasted back.
     */
    abstract public function refusesCodeIn(string $output): bool;

    /**
     * The name of the provider's login file in an account's folder.
     */
    abstract public function loginFile(): string;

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
     * Whether a login the journal holds signs the driver in on another machine as well. One that does not only works on a
     * machine where the user signed in themselves.
     */
    public function worksOnOtherMachines(): bool
    {
        return false;
    }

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
     * Whether a driver in a container gets a copy of the login made for it, in place of the saved file.
     */
    public function lendsCopy(): bool
    {
        return false;
    }

    /**
     * The copy of the login a driver in a container is lent; none for a login that cannot be read.
     *
     * @param  string  $login
     * @return Option<string>
     */
    public function lentCopyOf(#[SensitiveParameter] string $login): Option
    {
        return new Some($login);
    }

    /**
     * Where the driver reads its login inside its container.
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
