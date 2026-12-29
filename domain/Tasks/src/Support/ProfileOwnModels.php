<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Profiles\Contracts\ProfileContract;
use Domain\Profiles\Contracts\ProfilesApi;
use Domain\Profiles\ProfileFilters;
use Domain\Profiles\ProfilesDomain;
use Domain\Tasks\Contracts\OwnModelSource;
use Override;

/**
 * The model the profile of an agent names is its own, such as that of a reviewer.
 */
#[RequiresOptionalDomain(ProfilesDomain::class)]
final readonly class ProfileOwnModels implements OwnModelSource
{
    public function __construct(private ProfilesApi $profiles) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isOwnModel(string $actorId, string $provider, string $model): bool
    {
        return $this->profiles->findFirst(ProfileFilters::forAgent($actorId))
            ->filter(static fn (ProfileContract $profile): bool => $profile->model === $model
                && $profile->driver->key() === $provider)
            ->isDefined();
    }
}
