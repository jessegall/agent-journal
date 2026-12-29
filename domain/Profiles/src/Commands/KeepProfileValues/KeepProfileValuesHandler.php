<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\KeepProfileValues;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\Data\ShippedPartsData;
use Domain\Profiles\Models\Profile;

#[Handles(KeepProfileValuesCommand::class)]
final readonly class KeepProfileValuesHandler extends CommandHandler
{
    /**
     * Keeps the user's values of the parts.
     */
    public function handle(Profile $profile, Actor $actor, ShippedPartsData $data): Profile
    {
        $profile->keepOwnValues($actor, $data);

        return $profile;
    }
}
