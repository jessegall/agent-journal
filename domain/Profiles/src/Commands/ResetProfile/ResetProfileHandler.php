<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\ResetProfile;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\Data\ShippedPartsData;
use App\Engine\Domains\Exceptions\ShippedRefused;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Shipping\ShippedProfiles;

#[Handles(ResetProfileCommand::class)]
final readonly class ResetProfileHandler extends CommandHandler
{
    public function __construct(private ShippedProfiles $shipped) {}

    /**
     * Resets the parts to what this version ships.
     */
    public function handle(Profile $profile, Actor $actor, ShippedPartsData $data): Profile
    {
        $shipped = $this->shipped->versionOf($profile)->getOrThrow(ShippedRefused::notShipped($profile->name));

        $profile->resetShipped($actor, $shipped, $data);

        return $profile;
    }
}
