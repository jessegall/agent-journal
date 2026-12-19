<?php

declare(strict_types=1);

namespace Domain\Scripts\Bindings;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\ProfilesApi;
use Domain\Profiles\ProfilesDomain;
use Domain\Profiles\Resources\ProfileResource;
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
        $profile = $this->profiles->forAgent($actor->getKey());

        return iterator_to_array($profile->map(self::referenceOf(...)), false);
    }

    /**
     * The reference to the profile.
     */
    private static function referenceOf(ProfileResource $profile): RecordReference
    {
        return RecordReference::to(Profile::class, $profile->id);
    }
}
