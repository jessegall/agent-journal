<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Profiles\Models\Profile;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The request of a page about one profile.
 */
#[Scoped]
class ProfileRequest extends RecordRequest
{
    /**
     * The profile the address names; not found when it does not exist.
     */
    #[Override]
    public function record(): Profile
    {
        return once(fn (): Profile => Profile::query()->withRemoved()->offered()->findOrFail($this->recordId()));
    }

    /**
     * The route value that holds the profile's id.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'profile';
    }
}
