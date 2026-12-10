<?php

declare(strict_types=1);

namespace App\Deprecated\Console\Commands;

use App\Deprecated\Access\Commands\EnsureInstallationOwner\EnsureInstallationOwnerCommand;
use App\Deprecated\Access\Data\InstallationOwnerResult;
use App\Deprecated\Bus\Contracts\JournalCommandDispatcher;
use App\Deprecated\Console\Support\ConsoleInputStream;
use Illuminate\Console\Command;
use Illuminate\Container\Attributes\Config;

/**
 * Makes the owner account the installation's settings name, or sets its password, with the password read from the
 * command's input, so the password never sits in a file, an argument or the environment; only its hash is kept.
 *
 * @deprecated
 */
final class ProvisionOwnerCommand extends Command
{
    protected $signature = 'access:owner-provision {--name=Owner : The owner\'s name}';

    protected $description = 'Make the owner account from JOURNAL_OWNER_EMAIL with the password read from the input';

    public function handle(
        #[Config('journal.access.owner_email')]
        string|null $email,
        JournalCommandDispatcher $commands,
    ): int {
        if ($this->hasNoOwnerEmail($email)) {
            $this->error('No owner email is set, so no owner account is made.');

            return self::FAILURE;
        }

        $password = $this->readPassword();

        if (! $this->hasPassword($password)) {
            $this->error('No password came in, so no owner account is made.');

            return self::FAILURE;
        }

        return $this->provisionOwner($commands, $email, $password);
    }

    /**
     * The password from the command's input stream: the one a caller handed the console input, or the process's own.
     */
    private function readPassword(): string
    {
        $stream = new ConsoleInputStream($this->input)->stream();
        $input = (string) stream_get_contents($stream);

        return rtrim($input, "\r\n");
    }

    private function provisionOwner(JournalCommandDispatcher $commands, string $email, string $password): int
    {
        $command = new EnsureInstallationOwnerCommand($email, $password, (string) $this->option('name'));
        $provisioned = $commands->run('installation owner', $command)->get();

        if ($this->wasOwnerCreated($provisioned)) {
            $this->info("Created the owner account {$email}.");
        }

        if ($this->hasChangedPassword($provisioned)) {
            $this->info("Set the password of the owner account {$email}.");
        }

        return self::SUCCESS;
    }

    /** @phpstan-assert-if-true !'' $password */
    private function hasPassword(string $password): bool
    {
        return $password !== '';
    }

    /** @phpstan-assert-if-false !=null $email */
    private function hasNoOwnerEmail(string|null $email = null): bool
    {
        return $email === null || $email === '';
    }

    private function wasOwnerCreated(InstallationOwnerResult $provisioned): bool
    {
        return (bool) ($provisioned->wasCreated);
    }

    private function hasChangedPassword(InstallationOwnerResult $provisioned): bool
    {
        return (bool) ($provisioned->hasChangedPassword);
    }
}
