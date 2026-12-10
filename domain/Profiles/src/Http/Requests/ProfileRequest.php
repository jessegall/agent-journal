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
    protected const string PARAMETER = 'profile';

    /**
     * The profile the address names; not found when it does not exist.
     */
    public function profile(): Profile
    {
        return $this->store(ProfilesStore::class)->findOrFail($this->recordId());
    }
}
