<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\KeepProfileValues;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Domains\Data\ShippedPartsData;
use Domain\Profiles\Commands\ProfileCommand;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Resources\ProfileResource;

/**
 * Keeps the user's values of parts of a shipped profile over the new version.
 *
 * @extends ProfileCommand<ProfileResource>
 */
#[PageCommand]
#[Policy(Profile::class, Authorize::Update)]
final readonly class KeepProfileValuesCommand extends ProfileCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Profile::class)]
        public string $profileId,
        public ShippedPartsData $data,
    ) {}
}
