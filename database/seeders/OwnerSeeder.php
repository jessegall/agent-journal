<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Access\Commands\EnsureInstallationOwner\EnsureInstallationOwnerCommand;
use App\Bus\Contracts\JournalCommandDispatcher;
use App\Bus\Enums\CommandEntry;
use Illuminate\Database\Seeder;

/**
 * Creates the local owner account, so the running app can be signed into. Set JOURNAL_OWNER_EMAIL to its email
 * (owner@journal.local); creating it grants nothing by itself.
 */
final class OwnerSeeder extends Seeder
{
    public function run(JournalCommandDispatcher $commands): void
    {
        $commands->runAsJournal(
            CommandEntry::HostControl,
            'installation owner',
            new EnsureInstallationOwnerCommand('owner@journal.local', 'password', 'Owner'),
        );
    }
}
