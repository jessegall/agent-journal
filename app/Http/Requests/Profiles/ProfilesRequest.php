<?php

declare(strict_types=1);

namespace App\Http\Requests\Profiles;

use App\Values\ProfileKey;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The Profiles page's route: the profile read beside the list, named by its key, or none on the list's own address.
 */
final class ProfilesRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }

    public function shownKey(): ProfileKey|null
    {
        $key = $this->route('profile');

        return is_string($key) ? ProfileKey::from($key) : null;
    }
}
