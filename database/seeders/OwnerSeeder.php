<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Deprecated\Access\Commands\EnsureInstallationOwner\EnsureInstallationOwnerCommand;
use App\Deprecated\Bus\Contracts\JournalCommandDispatcher;
use Illuminate\Database\Seeder;

/**
 * Creates the local owner account (owner@journal.local), so the running app can be signed into; creating it grants
 * nothing by itself.
 */
final class OwnerSeeder extends Seeder
{
    public function run(JournalCommandDispatcher $commands): void
    {
        $commands->run('installation owner', new EnsureInstallationOwnerCommand('owner@journal.local', 'password', 'Owner'));
    }
}
