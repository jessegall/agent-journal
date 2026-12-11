<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\ProfilesStore;

/**
 * The request that changes a profile: its name, program, model and brief.
 */
final class UpdateProfileRequest extends RecordRequest
{
    /**
     * The rules the fields follow.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'program' => ['required', 'string', 'max:32'],
            'model' => ['required', 'string', 'max:64'],
            'brief' => ['required', 'string'],
        ];
    }

    /**
     * The change the request asks for.
     */
    public function update(): UpdateProfileData
    {
        return UpdateProfileData::from($this->validated());
    }

    /**
     * The profile the address names; not found when it does not exist.
     */
    public function record(): Profile
    {
        return $this->store(ProfilesStore::class)->findOrFail($this->recordId());
    }

    /**
     * The route value that holds the profile's id.
     */
    protected function routeParameter(): string
    {
        return 'profile';
    }
}
