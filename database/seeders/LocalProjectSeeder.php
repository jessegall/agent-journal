<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Bus\Contracts\JournalCommandDispatcher;
use App\Bus\Enums\CommandEntry;
use App\Projects\Commands\ProvisionLocalProject\ProvisionLocalProjectCommand;
use Illuminate\Config\Repository;
use Illuminate\Database\Seeder;

/**
 * Makes the local app's own project, as an installation that runs agents itself does; seeding again makes nothing
 * twice.
 */
final class LocalProjectSeeder extends Seeder
{
    public function run(Repository $config, JournalCommandDispatcher $commands): void
    {
        $commands->runAsJournal(
            CommandEntry::HostControl,
            'projects local-provision',
            new ProvisionLocalProjectCommand(
                $config->string('journal.processes.project_key'),
                $config->string('journal.processes.project_label'),
            ),
        );
    }
}
