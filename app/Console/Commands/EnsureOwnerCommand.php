<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Access\Commands\EnsureInstallationOwner\EnsureInstallationOwnerCommand;
use App\Bus\Contracts\JournalCommands;
use App\Bus\Enums\CommandEntry;
use Illuminate\Console\Command;
use Illuminate\Container\Attributes\Config;

/**
 * Makes sure the owner account the installation's settings name exists with the password they give, so its login
 * stays the same across every install and every reset; without both settings it does nothing.
 */
final class EnsureOwnerCommand extends Command
{
    protected $signature = 'access:owner-ensure';

    protected $description = 'Create the owner account from JOURNAL_OWNER_EMAIL and JOURNAL_OWNER_PASSWORD, or reset its password';

    public function handle(
        #[Config('journal.access.owner_email')]
        string|null $email,
        #[Config('journal.access.owner_password')]
        string|null $password,
        JournalCommands $commands,
    ): int {
        if ($email === null || $email === '' || $password === null || $password === '') {
            $this->info('No owner email and password are set, so no owner account is made.');

            return self::SUCCESS;
        }

        $ensured = $commands->runAsJournal(
            CommandEntry::HostControl,
            'installation owner',
            new EnsureInstallationOwnerCommand($email, $password),
        );

        if ($ensured->wasCreated) {
            $this->info("Created the owner account {$email}.");
        }

        if ($ensured->hasChangedPassword) {
            $this->info("Set the password of the owner account {$email}.");
        }

        return self::SUCCESS;
    }
}
