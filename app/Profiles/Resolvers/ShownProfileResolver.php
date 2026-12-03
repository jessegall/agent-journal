<?php

declare(strict_types=1);

namespace App\Profiles\Resolvers;

use App\Http\Pages\Resolver;
use App\Http\Requests\Profiles\ProfilesRequest;
use App\Http\View\Profiles\ProfileDetail;
use App\Profiles\Models\Profile;
use App\Profiles\Models\ProfileRevision;
use App\Sessions\Contracts\ProfileRepository;
use App\Sessions\Contracts\ProfileRules;

/**
 * The profile the Profiles page's address names, read in full: its kind, the work it does, its preferred driver, how many run, its rules and script; a retired one says only that. None while the page names none.
 *
 * @extends Resolver<ProfileDetail|null>
 */
final class ShownProfileResolver extends Resolver
{
    public function __construct(
        private readonly ProfilesRequest $request,
        private readonly ProfileRepository $profiles,
        private readonly ProfileRules $rules,
    ) {}

    public function resolve(): ProfileDetail|null
    {
        if (! $this->request->isShowingOne()) {
            return null;
        }

        $key = $this->request->shownKey();
        $profile = Profile::findByKey($key);

        if ($profile->isRetired()) {
            return ProfileDetail::retired($profile->key, $profile->label, $profile->description);
        }

        $snapshot = $this->profiles->snapshotFor($key);
        $script = ProfileRevision::findCurrentOf($profile)->script_source;

        $tier = $snapshot->preferredTier->label();
        $tierDescription = $snapshot->preferredTier->description();
        $instances = $snapshot->instances->label();
        $rules = $this->rules->of($key);

        return new ProfileDetail(
            key: $profile->key,
            label: $profile->label,
            description: $profile->description,
            isRetired: false,
            type: $snapshot->base->label,
            tier: $tier,
            tierDescription: $tierDescription,
            preferredDriver: $snapshot->start->preferredDriver,
            instances: $instances,
            rules: $rules,
            script: $script->isEmpty() ? null : $script->text,
        );
    }
}
