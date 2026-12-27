<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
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
        return self::of(
            $profile->id,
            $profile->name,
            Icon::IdCard,
            route('profiles.show', $profile->id),
        )->withLine("{$profile->driver->label()} · {$profile->driver->models()->labelOf($profile->model)}");
    }
}
