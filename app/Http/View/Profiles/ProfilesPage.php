<?php

declare(strict_types=1);

namespace App\Http\View\Profiles;

use App\Http\Requests\Profiles\ProfilesRequest;
use App\Models\Agents\MainAgentDesignation;
use App\Models\Profiles\Profile;
use App\Models\Profiles\ProfileRevision;
use App\Sessions\Contracts\ProfileResolver;
use App\Sessions\Contracts\ProfileRules;
use App\Values\ProfileKey;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Profiles page: the first hundred profiles, and the one its address names read beside them.
 */
#[TypeScript]
final class ProfilesPage extends Data
{
    private const int ROWS = 100;

    /** @var list<ProfileRow> */
    #[DataCollectionOf(ProfileRow::class)]
    public readonly Lazy|array $profiles;

    public readonly Lazy|ProfileDetail|null $shown;

    public readonly Lazy|string|null $mainAgentProfileKey;

    public function __construct(
        // ----------[ Dependencies ]----------

        #[Hidden, FromContainer(ProfilesRequest::class)]
        public readonly ProfilesRequest $request,
        #[Hidden, FromContainer(ProfileResolver::class)]
        public readonly ProfileResolver $resolver,
        #[Hidden, FromContainer(ProfileRules::class)]
        public readonly ProfileRules $rules,
    ) {
        $this->profiles = Lazy::closure(fn () => $this->resolveProfiles());
        $this->shown = Lazy::closure(fn () => $this->resolveShown());
        $this->mainAgentProfileKey = Lazy::closure(fn () => $this->resolveMainAgentProfileKey());
    }

    // ----------[ Resolvers ]----------

    /**
     * @return list<ProfileRow>
     */
    private function resolveProfiles(): array
    {
        return array_map(ProfileRow::fromProfile(...), Profile::findListed(self::ROWS));
    }

    private function resolveShown(): ProfileDetail|null
    {
        $key = $this->request->shownKey();

        return $key === null ? null : $this->detailOf($key);
    }

    private function resolveMainAgentProfileKey(): string|null
    {
        return MainAgentDesignation::resolveDesignatedProfileKey();
    }

    private function detailOf(ProfileKey $key): ProfileDetail
    {
        $profile = Profile::findByKey($key);

        if ($profile->isRetired()) {
            return ProfileDetail::retired($profile->key, $profile->label, $profile->description);
        }

        $snapshot = $this->resolver->snapshotFor($key);
        $script = ProfileRevision::findCurrentOf($profile)->script_source;

        return new ProfileDetail(
            key: $profile->key,
            label: $profile->label,
            description: $profile->description,
            isRetired: false,
            type: $snapshot->base->label,
            tier: $snapshot->preferredTier->label(),
            tierDescription: $snapshot->preferredTier->description(),
            preferredDriver: $snapshot->start->preferredDriver,
            instances: str_replace('_', ' ', $snapshot->instances->value),
            rules: $this->rules->of($key),
            script: $script->isEmpty() ? null : $script->text,
        );
    }
}
