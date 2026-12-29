<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Support\ProfileRunsOn;
use Illuminate\Container\Container;

/**
 * A profile as an item of its list, built from the model.
 */
final class ProfileListItemData extends ListPageItemData
{
    /**
     * A profile as an item of the profiles list: its name, what it is for and, with a driver the user has, that driver's
     * mark, model and effort.
     */
    public static function fromProfile(Profile $profile): ListPageItemData
    {
        $item = self::of($profile->id, $profile->name, Icon::IdCard, route('profiles.show', $profile->id));
        $runsOn = Container::getInstance()->make(ProfileRunsOn::class);

        foreach ($profile->description as $line) {
            $item = $item->withLine($line);
        }

        foreach ($runsOn->driverOf($profile) as $driver) {
            $choice = $runsOn->choiceOf($profile, $driver);
            $models = $driver->models();
            $words = "{$models->labelOf($choice->model)} · {$models->effortLabelOf($choice->effort)}";
            $item = $item->withDriverMark($driver->mark())->withDetail($words);
        }

        if ($profile->partsWithNewVersion() !== []) {
            return $item->withTag(__('core.shipped.new_version'));
        }

        return $item;
    }
}
