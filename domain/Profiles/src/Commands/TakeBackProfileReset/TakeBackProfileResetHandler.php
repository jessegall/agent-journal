<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\TakeBackProfileReset;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Profiles\Models\Profile;

#[Handles(TakeBackProfileResetCommand::class)]
final readonly class TakeBackProfileResetHandler extends CommandHandler
{
    /**
     * Takes the last reset back.
     */
    public function handle(Profile $profile, Actor $actor): Profile
    {
        $profile->takeBackReset($actor);

        return $profile;
    }
}
