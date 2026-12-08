<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Bus\Contracts\JournalCommandDispatcher;
use App\Projects\Commands\CreateProject\CreateProjectCommand;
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
        $commands->run(new CreateProjectCommand(
            $config->string('journal.processes.project_key'),
            $config->string('journal.processes.project_label'),
        ));
    }
}
