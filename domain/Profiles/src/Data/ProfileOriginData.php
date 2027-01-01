<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Profiles\Enums\ProfileOrigin;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Shipping\ShippedProfiles;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The origin and mark of a shipped profile.
 */
#[TypeScript]
final class ProfileOriginData extends JournalData
{
    public function __construct(public readonly ProfileOrigin $mark, public readonly string $label) {}

    /**
     * The origin of a shipped profile, or none for a person's profile.
     *
     * @param  Profile  $profile
     * @param  ShippedProfiles  $shipped
     * @return Option<self>
     */
    public static function ofProfile(Profile $profile, ShippedProfiles $shipped): Option
    {
        if (! $profile->isShipped()) {
            return new None();
        }

        $changed = $profile->changedParts() !== [];
        $source = $shipped->broughtByOf($profile);

        $mark = match (true) {
            $changed => ProfileOrigin::Changed,
            $source->isDefined() => ProfileOrigin::Plugin,
            default => ProfileOrigin::BuiltIn,
        };

        $label = match ($mark) {
            ProfileOrigin::BuiltIn => __('profiles.profile_page.built_in'),
            ProfileOrigin::Plugin => __('profiles.profile_page.brought_by', ['name' => $source->get()]),
            ProfileOrigin::Changed => $source->map(self::changedSource(...))
                ->getOrElse(__('profiles.profile_page.built_in_changed')),
        };

        return new Some(self::from([
            'mark' => $mark,
            'label' => $label,
        ]));
    }

    /**
     * The words for a changed profile from an extension.
     */
    private static function changedSource(string $name): string
    {
        return __('profiles.profile_page.brought_by_changed', ['name' => $name]);
    }
}
