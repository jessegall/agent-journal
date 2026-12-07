<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Bus\Contracts\JournalCommandDispatcher;
use App\Bus\Enums\CommandEntry;
use Domain\Profiles\Commands\InstallBuiltInProfiles\InstallBuiltInProfilesCommand;
use Illuminate\Database\Seeder;

/**
 * Installs the built-in profiles every agent starts on; installing them again adds no revision.
 */
final class BuiltInProfileSeeder extends Seeder
{
    public function run(JournalCommandDispatcher $dispatchers): void
    {
        $dispatchers->runAsJournal(CommandEntry::HostControl, 'built-in profiles', new InstallBuiltInProfilesCommand());
    }
}
