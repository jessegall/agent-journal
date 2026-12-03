<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Bus\ConsoleOwner;
use App\Bus\Contracts\CommandBus;
use App\Bus\Exceptions\ConsoleOwnerMissing;
use App\Profiles\Commands\ActivateProfiles\ActivateProfilesCommand;
use App\Profiles\Data\ProfileActivation;
use App\Profiles\Dtos\ActivatedProfile;
use App\Profiles\Dtos\DraftExpectations;
use App\Profiles\ProfileProposal;
use Illuminate\Console\Command;
use Illuminate\Container\Attributes\Config;

/**
 * The local owner activates the proposal in config/journal.php (profiles): it is checked whole, and each profile gets its next
 * revision only when every one passes.
 */
final class ProfileActivateCommand extends Command
{
    /**
     * A journal whose owner has not signed up yet has nobody to activate the profiles as: the install goes on, says
     * so, and the first install after the owner signs up activates them.
     */
    public const string NO_OWNER_YET = 'No owner has signed up yet, so the profiles are activated by the first install after the owner signs up.';

    protected $signature = 'profile:activate {--draft=* : Expected revisions as profile=revision}';

    protected $description = 'Activate the built-in profiles and the profile proposal in config/journal.php (profiles)';

    /**
     * @param  array<string, mixed>  $profiles
     */
    public function handle(
        ConsoleOwner $owner,
        CommandBus $commands,
        #[Config('journal.profiles')]
        array $profiles,
    ): int {
        try {
            $activation = $owner->within(fn (): ProfileActivation => $this->activation($commands, $profiles));
        } catch (ConsoleOwnerMissing) {
            $this->warn(self::NO_OWNER_YET);

            return self::SUCCESS;
        }

        $this->line("Configuration {$activation->configurationDigest}");

        foreach ($activation->profiles as $profile) {
            $this->line($this->describe($profile));
        }

        return self::SUCCESS;
    }

    private function describe(ActivatedProfile $profile): string
    {
        return "{$profile->key}: revision {$profile->revision}, {$profile->change->value}";
    }

    /**
     * @param  array<string, mixed>  $profiles
     */
    private function activation(CommandBus $commands, array $profiles): ProfileActivation
    {
        $proposal = ProfileProposal::fromConfiguration($profiles)->withBuiltIns();
        $drafts = array_values(array_filter($this->option('draft'), is_string(...)));

        return $commands->run(new ActivateProfilesCommand($proposal, DraftExpectations::fromOptions($drafts)));
    }
}
