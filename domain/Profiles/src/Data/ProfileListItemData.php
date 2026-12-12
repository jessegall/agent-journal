<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Http\Data\ListPageItemData;
use App\Http\Enums\Icon;
use Domain\Profiles\Models\Profile;

/**
 * A profile as an item of its list, built from the model.
 */
final class ProfileListItemData extends ListPageItemData
{
    /**
     * A profile as an item of the profiles list, with its number and name.
     */
    public static function fromProfile(Profile $profile): ListPageItemData
    {
        $href = route('profiles.show', $profile->id);

        return self::of(
            $profile->id,
            $profile->name,
            Icon::Profiles,
            $href,
        )->withLine("{$profile->program} · {$profile->model}");
    }
}
