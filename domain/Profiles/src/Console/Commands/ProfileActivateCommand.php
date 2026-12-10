<?php

declare(strict_types=1);

namespace Domain\Profiles\Console\Commands;

use App\Deprecated\Bus\ConsoleOwner;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Bus\Contracts\JournalCommandDispatcher;
use App\Deprecated\Bus\Exceptions\ConsoleOwnerMissing;
use Domain\Profiles\Commands\ActivateProfiles\ActivateProfilesCommand;
use Domain\Profiles\Commands\InstallBuiltInProfiles\InstallBuiltInProfilesCommand;
use Domain\Profiles\Data\ActivatedProfile;
use Domain\Profiles\Data\ProfileActivation;
use Domain\Profiles\Dtos\DraftExpectation;
use Domain\Profiles\Support\ConfiguredProfileProposal;
use Illuminate\Console\Command;

/**
 * The local owner activates the proposal in config/journal.php (profiles): it is checked whole, and each profile gets its next
 * revision only when every one passes. Before the owner signs up the journal installs the built-ins itself, so every
 * update brings a changed built-in definition; an unchanged one adds no revision.
 *
 * @deprecated
 */
final class ProfileActivateCommand extends Command
{
    /**
     * A journal whose owner has not signed up yet has nobody to activate the profiles as: the journal installs them
     * itself, as its first install does, and says so.
     */
    public const string NO_OWNER_YET = 'No owner has signed up yet, so the journal installs the profiles itself.';

    protected $signature = 'profile:activate {--draft=* : Expected revisions as profile=revision}';

    protected $description = 'Activate the built-in profiles and the profile proposal in config/journal.php (profiles)';

    public function handle(
        ConsoleOwner $owner,
        CommandBus $commands,
        JournalCommandDispatcher $journal,
        ConfiguredProfileProposal $profiles,
    ): int {
        try {
            $activation = $owner->within(fn (): ProfileActivation => $this->activation($commands, $profiles));
        } catch (ConsoleOwnerMissing) {
            $this->warn(self::NO_OWNER_YET);

            $activation = $journal->run('built-in profiles', new InstallBuiltInProfilesCommand())->get();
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

    private function activation(CommandBus $commands, ConfiguredProfileProposal $profiles): ProfileActivation
    {
        $proposal = $profiles->proposal();
        $drafts = array_values(array_filter($this->option('draft'), is_string(...)));

        return $commands->run(new ActivateProfilesCommand($proposal, DraftExpectation::fromOptions($drafts)))->get();
    }
}
