<?php

declare(strict_types=1);

namespace App\Http\Requests\Profiles;

use App\Http\Requests\Web\Concerns\ReadsRouteValue;
use App\Profiles\Data\ProfileKey;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The Profiles page's route: the profile read beside the list, named by its key, or none on the list's own address.
 */
final class ProfilesRequest extends FormRequest
{
    use ReadsRouteValue;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }

    public function isShowingOne(): bool
    {
        return $this->hasRouteValue('profile');
    }

    public function targetProfileKey(): ProfileKey
    {
        return ProfileKey::fromString($this->routeText('profile'));
    }
}
