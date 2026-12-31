<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Shipping\ShippedProfiles;
use Domain\Profiles\Support\ProfileRunsOn;
use Illuminate\Container\Container;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A profile as an item of its list, built from the model.
 */
#[TypeScript]
final class ProfileListItemData extends ListPageItemData
{
    /**
     * @param  string  $key
     * @param  string  $label
     * @param  Option<string>  $line
     * @param  Option<DriverMarkData>  $driverMark
     * @param  Option<string>  $detail
     * @param  Option<ProfileOriginData>  $origin
     * @param  Option<string>  $tooltip
     */
    public function __construct(
        string $key,
        string $label,
        Option $line,
        Option $driverMark,
        Option $detail,
        public readonly Option $origin,
        public readonly Option $tooltip,
    ) {
        parent::__construct(key: $key, label: $label, line: $line, icon: Icon::IdCard,
            href: new Some(route('profiles.show', $key)), driverMark: $driverMark, detail: $detail);
    }

    /**
     * A profile as an item of the profiles list: its name, what it is for and, with a driver the user has, that driver's
     * mark, model and effort.
     */
    public static function fromProfile(Profile $profile): ListPageItemData
    {
        $runsOn = Container::getInstance()->make(ProfileRunsOn::class);
        $shipped = Container::getInstance()->make(ShippedProfiles::class);
        $origin = ProfileOriginData::ofProfile($profile, $shipped);
        $mark = new None();
        $detail = new None();
        $tooltip = new None();

        foreach ($runsOn->driverOf($profile) as $driver) {
            $choice = $runsOn->choiceOf($profile, $driver);
            $models = $driver->models();
            $words = $models->labelOf($choice->model);
            $mark = new Some($driver->mark());
            $detail = new Some($words);
            $tooltip = new Some(implode(' · ', [$driver->label(), $words, $models->effortLabelOf($choice->effort)]));
        }

        $item = new self($profile->id, $profile->name, $profile->description, $mark, $detail, $origin, $tooltip);

        if ($profile->partsWithNewVersion() !== []) {
            return $item->withTag(__('core.shipped.new_version'));
        }

        return $item;
    }
}
