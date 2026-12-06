<?php

declare(strict_types=1);

namespace App\Http\Pages\Profiles\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Http\Pages\Profiles\Contracts\ProfileRuleSource;
use App\Http\Requests\Profiles\ProfilesRequest;
use App\Http\View\Profiles\ProfilePageTargetData;
use App\Profiles\Models\Profile;
use App\Profiles\ProfileKey;
use App\Resolvers\Profiles\ProfileResolver;
use App\Resolvers\Profiles\ProfileRevisionResolver;
use App\Sessions\Contracts\ProfileRepository;
use Illuminate\Container\Attributes\Scoped;

/**
 * The profile the Profiles page's address names, read in full: its kind, the work it does, its preferred driver, how many run, its rules and script; a retired one says only that. None while the page names none.
 *
 * @extends PageDataResolver<ProfilePageTargetData>
 */
#[Scoped]
final class ProfilePageTargetResolver extends PageDataResolver
{
    public function __construct(
        private readonly ProfilesRequest $request,
        private readonly ProfileRepository $profiles,
        private readonly ProfileRuleSource $rules,
    ) {}

    protected function resolveValue(): ProfilePageTargetData
    {
        $key = $this->request->targetProfileKey();
        $profile = ProfileResolver::byKey($key)->one()->resolve();

        if ($profile->isRetired()) {
            $resource = $profile->asResource();

            return ProfilePageTargetData::retired($resource->key, $resource->label, $resource->description);
        }

        return $this->activeTarget($profile, $key);
    }

    private function activeTarget(Profile $profile, ProfileKey $key): ProfilePageTargetData
    {
        $snapshot = $this->profiles->snapshotFor($key);
        $script = ProfileRevisionResolver::currentFor($profile)->one()->resolve()->script_source;

        $tier = $snapshot->preferredTier->label();
        $tierDescription = $snapshot->preferredTier->description();
        $rules = $this->rules->of($key);

        $resource = $profile->asResource();

        return new ProfilePageTargetData(
            key: $resource->key,
            label: $resource->label,
            description: $resource->description,
            isRetired: false,
            type: $snapshot->base->label,
            tier: $tier,
            tierDescription: $tierDescription,
            preferredDriver: $snapshot->start->preferredDriver,
            rules: $rules,
            script: $script->isEmpty() ? null : $script->text,
        );
    }
}
