<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Drivers\Accounts\Contracts\LoginFileWriter;
use App\Engine\Drivers\Accounts\Exceptions\AccountRefused;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Filesystem\Filesystem;

/**
 * Lends a driver in a container a copy of its account's login, which journal-provider-sign-in holds in memory while it runs.
 */
#[Scoped]
final readonly class SignInLender
{
    /**
     * The script that runs another program with the lent copy, written into that program's folder.
     */
    private const string SCRIPT = 'journal-provider-sign-in.sh';

    /**
     * The folder of the container, kept in memory, that holds the copies.
     */
    private const string MEMORY_FOLDER = '/run/journal-sign-in';

    /**
     * The program runs as the agent image's own user, which must be able to read what the journal wrote.
     */
    private const int FILE_MODE = 0644;

    public function __construct(private LoginFileWriter $logins, private Filesystem $files) {}

    /**
     * Whether the account has a saved login a program can be given: one that is lent has to be readable.
     */
    public function canSignIn(string $accountId, AccountProvider $provider): bool
    {
        if (! $this->logins->hasLogin($accountId, $provider)) {
            return false;
        }

        return ! $provider->signIn()->lendsCopy() || $this->copyOf($accountId, $provider)->isDefined();
    }

    /**
     * Writes the copy of the account's login into the program's folder and gives the words its command starts with; none
     * for a provider whose saved login the container sees itself.
     *
     * @param  string  $folder
     * @param  string  $inside  the path the program sees the folder at
     * @param  string  $accountId
     * @param  AccountProvider  $provider
     * @return list<string>
     *
     * @throws AccountRefused when the account has no saved login that can be read
     */
    public function lend(string $folder, string $inside, string $accountId, AccountProvider $provider): array
    {
        $signIn = $provider->signIn();

        if (! $signIn->lendsCopy()) {
            return [];
        }

        $missing = AccountRefused::loginMissing($accountId, $provider->key());
        $copy = $this->copyOf($accountId, $provider)->getOrThrow($missing);

        $this->write("{$folder}/sign-in.json", $copy);
        $this->write("{$folder}/sign-in-at", $signIn->loginFilePathInContainer());
        $this->write("{$folder}/".self::SCRIPT, $this->files->get(__DIR__.'/scripts/'.self::SCRIPT));

        return ['sh', "{$inside}/".self::SCRIPT, $inside];
    }

    /**
     * The container with the memory the copy is held in, for a provider that is lent one.
     */
    public function roomIn(ContainerStart $container, AccountProvider $provider): ContainerStart
    {
        if (! $provider->signIn()->lendsCopy()) {
            return $container;
        }

        return $container->withScratch(self::MEMORY_FOLDER, 1);
    }

    /**
     * The copy made of the account's saved login; none when there is none or it cannot be read.
     *
     * @param  string  $accountId
     * @param  AccountProvider  $provider
     * @return Option<string>
     */
    private function copyOf(string $accountId, AccountProvider $provider): Option
    {
        if (! $this->logins->hasLogin($accountId, $provider)) {
            return new None();
        }

        return $provider->signIn()->lentCopyOf($this->files->get($this->logins->loginPathOf($accountId, $provider)));
    }

    /**
     * Writes the file for the program to read.
     */
    private function write(string $path, #[\SensitiveParameter] string $contents): void
    {
        $this->files->put($path, $contents);

        $this->files->chmod($path, self::FILE_MODE);
    }
}
