<?php

declare(strict_types=1);

namespace Domain\Scripts\Bindings;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Profiles\Contracts\ProfileContract;
use Domain\Profiles\Contracts\ProfilesApi;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\ProfileFilters;
use Domain\Profiles\ProfilesDomain;
use Domain\Scripts\Contracts\ScriptBinding;
use Override;

/**
 * Scripts that belong to a profile: they run for the agents on it, and only its creator changes them.
 */
#[RequiresOptionalDomain(ProfilesDomain::class)]
final readonly class ProfileScriptBinding implements ScriptBinding
{
    public function __construct(private ProfilesApi $profiles) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function record(): string
    {
        return Profile::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recordsOf(Actor $actor): array
    {
        $profile = $this->profiles->findMany(ProfileFilters::forAgent($actor->actorId()));

        return $profile->map(self::referenceOf(...))->values()->all();
    }

    /**
     * The reference to the profile.
     */
    private static function referenceOf(ProfileContract $profile): RecordReference
    {
        return RecordReference::to(Profile::class, $profile->id);
    }
}
