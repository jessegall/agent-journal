<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Pages\Profiles\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Http\Pages\Profiles\Contracts\ProfileRuleSource;
use App\Deprecated\Sessions\Contracts\AgentProfileReader;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\Data\ProfilePageTargetData;
use Domain\Profiles\Http\Requests\ProfilesRequest;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Resolvers\KeyedProfileResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * The profile the Profiles page's address names, read in full: its kind, the work it does, its preferred driver, how many run, its rules and script; a retired one says only that. None while the page names none.
 *
 * @extends PageDataResolver<ProfilePageTargetData>
 */
#[Scoped]
final class ProfilePageTargetDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly ProfilesRequest $request,
        private readonly AgentProfileReader $profiles,
        private readonly ProfileRuleSource $rules,
    ) {}

    protected function resolveValue(): ProfilePageTargetData
    {
        $key = $this->request->targetProfileKey()->start;
        $profile = KeyedProfileResolver::withKey($key)->resolve();

        if ($profile->isRetired()) {
            $resource = $profile->asResource();

            return ProfilePageTargetData::retired($resource->key, $resource->label, $resource->description);
        }

        return $this->activeTarget($profile, $key);
    }

    private function activeTarget(Profile $profile, StartProfileKey $key): ProfilePageTargetData
    {
        $snapshot = $this->profiles->snapshotFor($key);
        $profile->assertHasRevision();
        $script = $profile->currentRevision->script_source;

        $tier = $snapshot->preferredTier->label();
        $tierDescription = $snapshot->preferredTier->description();
        $rules = $this->rules->of($key);

        $resource = $profile->asResource();

        return new ProfilePageTargetData(
            key: $resource->key,
            label: $resource->label,
            description: $resource->description,
            isRetired: false,
            tier: $tier,
            tierDescription: $tierDescription,
            preferredDriver: $snapshot->start->preferredDriver,
            rules: $rules,
            script: $script->isEmpty() ? null : $script->text,
        );
    }
}
