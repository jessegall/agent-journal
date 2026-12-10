<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Deprecated\Bus\Contracts\JournalCommandDispatcher;
use Domain\Profiles\Commands\InstallBuiltInProfiles\InstallBuiltInProfilesCommand;
use Illuminate\Database\Seeder;

/**
 * Installs the built-in profiles every agent starts on; installing them again adds no revision.
 *
 * @deprecated
 */
final class BuiltInProfileSeeder extends Seeder
{
    public function run(JournalCommandDispatcher $dispatchers): void
    {
        $dispatchers->run('built-in profiles', new InstallBuiltInProfilesCommand());
    }
}
