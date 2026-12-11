<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\ProfilesStore;

/**
 * The request of a page about one profile.
 */
final class ProfileRequest extends RecordRequest
{
    /**
     * The profile the address names; not found when it does not exist.
     */
    public function record(): Profile
    {
        return $this->makeStore(ProfilesStore::class)->findOrFail($this->recordId());
    }

    /**
     * The route value that holds the profile's id.
     */
    protected function routeParameter(): string
    {
        return 'profile';
    }
}
