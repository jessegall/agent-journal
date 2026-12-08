<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\InstallBuiltInProfiles;

use App\Bus\Concerns\InteractsWithBus;
use Domain\Profiles\Commands\ApplyProfileProposal\ApplyProfileProposalCommand;
use Domain\Profiles\Commands\Support\ProfileCommandHandler;
use Domain\Profiles\Data\ProfileActivation;
use Domain\Profiles\Support\ProfileProposal;
use Generator;
use Illuminate\Container\Attributes\Config;

/**
 * Activates the built-in profiles with the project's proposal the same way an owner's activation does; an unchanged
 * definition adds no revision.
 */
final readonly class InstallBuiltInProfilesHandler extends ProfileCommandHandler
{
    use InteractsWithBus;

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

        return yield from $this->childResult(new ApplyProfileProposalCommand($proposal));
    }
}
