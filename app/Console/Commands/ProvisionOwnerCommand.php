<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Access\Commands\EnsureInstallationOwner\EnsureInstallationOwnerCommand;
use App\Bus\Contracts\JournalCommands;
use App\Bus\Enums\CommandEntry;
use Illuminate\Console\Command;
use Illuminate\Container\Attributes\Config;

/**
 * Makes the owner account the installation's settings name, or sets its password, with the password read from the
 * command's input, so the password never sits in a file, an argument or the environment; only its hash is kept.
 */
final class ProvisionOwnerCommand extends Command
{
    protected $signature = 'access:owner-provision {--from=php://stdin : The stream the password is read from}';

    protected $description = 'Make the owner account from JOURNAL_OWNER_EMAIL with the password read from the input';

    public function handle(
        #[Config('journal.access.owner_email')]
        string|null $email,
        JournalCommands $commands,
    ): int {
        if ($email === null || $email === '') {
            $this->error('No owner email is set, so no owner account is made.');

            return self::FAILURE;
        }

        $password = $this->readPassword();

        if ($password === '') {
            $this->error('No password came in, so no owner account is made.');

            return self::FAILURE;
        }

        $provisioned = $commands->runAsJournal(
            CommandEntry::HostControl,
            'installation owner',
            new EnsureInstallationOwnerCommand($email, $password),
        );

        if ($provisioned->wasCreated) {
            $this->info("Created the owner account {$email}.");
        }

        if ($provisioned->hasChangedPassword) {
            $this->info("Set the password of the owner account {$email}.");
        }

        return self::SUCCESS;
    }

    private function readPassword(): string
    {
        $from = (string) $this->option('from');
        $input = (string) file_get_contents($from);

        return rtrim($input, "\r\n");
    }
}
