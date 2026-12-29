<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\SwitchProfileInstruction;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Profiles\Data\SwitchProfileInstructionData;
use Domain\Profiles\Models\Profile;

#[Handles(SwitchProfileInstructionCommand::class)]
final readonly class SwitchProfileInstructionHandler extends CommandHandler
{
    /**
     * Gives the instruction or leaves it out.
     */
    public function handle(Profile $profile, Actor $actor, SwitchProfileInstructionData $data): Profile
    {
        $profile->switchInstruction($actor, $data);

        return $profile;
    }
}
