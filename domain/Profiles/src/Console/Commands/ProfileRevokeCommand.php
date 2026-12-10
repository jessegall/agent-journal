<?php

declare(strict_types=1);

namespace Domain\Profiles\Console\Commands;

use App\Deprecated\Bus\ConsoleOwner;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\Commands\RevokeProfiles\RevokeProfilesCommand;
use Illuminate\Console\Command;

/**
 * The local owner revokes profiles: new starts can no longer choose them, and the sessions started from their
 * current revisions are stopped.
 *
 * @deprecated
 */
final class ProfileRevokeCommand extends Command
{
    protected $signature = 'profile:revoke {keys* : The stable keys of the profiles}';

    protected $description = 'Revoke profiles and stop the sessions started from them';

    public function handle(ConsoleOwner $owner, CommandBus $commands): int
    {
        return $owner->within(fn () => $this->revokeProfiles($commands));
    }

    private function revokeProfiles(CommandBus $commands): int
    {
        $keys = array_map(fn (mixed $key) => StartProfileKey::fromString((string) $key), (array) $this->argument('keys'));
        $revoked = $commands->run(new RevokeProfilesCommand(array_values($keys)))->get();

        $this->line("Revoked {$revoked} profiles.");

        return self::SUCCESS;
    }
}
