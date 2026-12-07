<?php

declare(strict_types=1);

namespace Domain\Profiles\Console\Commands;

use App\Bus\ConsoleOwner;
use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\JournalCommandDispatcher;
use App\Bus\Enums\CommandEntry;
use App\Bus\Exceptions\ConsoleOwnerMissing;
use Domain\Profiles\Commands\ActivateProfiles\ActivateProfilesCommand;
use Domain\Profiles\Commands\InstallBuiltInProfiles\InstallBuiltInProfilesCommand;
use Domain\Profiles\Data\ActivatedProfile;
use Domain\Profiles\Data\ProfileActivation;
use Domain\Profiles\Dtos\DraftExpectation;
use Domain\Profiles\Support\ProfileProposal;
use Illuminate\Console\Command;
use Illuminate\Container\Attributes\Config;

/**
 * The local owner activates the proposal in config/journal.php (profiles): it is checked whole, and each profile gets its next
 * revision only when every one passes. Before the owner signs up the journal installs the built-ins itself, so every
 * update brings a changed built-in definition; an unchanged one adds no revision.
 */
final class ProfileActivateCommand extends Command
{
    /**
     * A journal whose owner has not signed up yet has nobody to activate the profiles as: the journal installs them
     * itself, as its first install does, and says so.
     */
    public const string NO_OWNER_YET = 'No owner has signed up yet, so the journal installs the profiles itself.';

    private const string TRUSTED_ENTRY = 'built-in profiles';

    protected $signature = 'profile:activate {--draft=* : Expected revisions as profile=revision}';

    protected $description = 'Activate the built-in profiles and the profile proposal in config/journal.php (profiles)';

    /**
     * @param  array<string, mixed>  $profiles
     */
    public function handle(
        ConsoleOwner $owner,
        CommandBus $commands,
        JournalCommandDispatcher $journal,
        #[Config('journal.profiles')]
        array $profiles,
    ): int {
        try {
            $activation = $owner->within(fn (): ProfileActivation => $this->activation($commands, $profiles));
        } catch (ConsoleOwnerMissing) {
            $this->warn(self::NO_OWNER_YET);

            $activation = $journal->runAsJournal(
                CommandEntry::HostControl,
                self::TRUSTED_ENTRY,
                new InstallBuiltInProfilesCommand(),
            )->get();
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

        return $commands->run(new ActivateProfilesCommand($proposal, DraftExpectation::fromOptions($drafts)))->get();
    }
}
