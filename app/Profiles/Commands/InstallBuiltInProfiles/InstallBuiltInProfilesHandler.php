<?php

declare(strict_types=1);

namespace App\Profiles\Commands\InstallBuiltInProfiles;

use App\Bus\Child;
use App\Bus\Contracts\CommandHandler;
use App\Profiles\Commands\ApplyProfileProposal\ApplyProfileProposalCommand;
use App\Profiles\Data\ProfileActivation;
use App\Profiles\ProfileProposal;
use Generator;
use Illuminate\Container\Attributes\Config;

/**
 * Activates the built-in profiles with the project's proposal the same way an owner's activation does; an unchanged
 * definition adds no revision.
 */
final readonly class InstallBuiltInProfilesHandler implements CommandHandler
{
    /**
     * @param  array<string, mixed>  $profiles
     */
    public function __construct(
        #[Config('journal.profiles')]
        private array $profiles,
    ) {}

    /**
     * @return Generator<int, ApplyProfileProposalCommand, ProfileActivation, ProfileActivation>
     */
    public function handle(InstallBuiltInProfilesCommand $command): Generator
    {
        $proposal = ProfileProposal::fromConfiguration($this->profiles)->withBuiltIns();

        return (yield from Child::run(new ApplyProfileProposalCommand($proposal)))->get();
    }
}
