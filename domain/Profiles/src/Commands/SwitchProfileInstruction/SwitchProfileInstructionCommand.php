<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\SwitchProfileInstruction;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Profiles\Commands\ProfileCommand;
use Domain\Profiles\Data\SwitchProfileInstructionData;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Resources\ProfileResource;

/**
 * Gives the agents of a profile an instruction, or leaves it out for them.
 *
 * @extends ProfileCommand<ProfileResource>
 */
#[PageCommand]
#[Policy(Profile::class, Authorize::Update)]
final readonly class SwitchProfileInstructionCommand extends ProfileCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Profile::class)]
        public string $profileId,
        public SwitchProfileInstructionData $data,
    ) {}
}
