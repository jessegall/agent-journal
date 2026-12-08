<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\ApplyProfileProposal;

use App\Access\Contracts\PolicyCatalogue;
use App\Access\Exceptions\GrantNotRegistered;
use App\Access\Exceptions\ProfilePolicyRefused;
use App\Actors\ActorReference;
use App\Bus\Attributes\Atomic;
use App\Sessions\Contracts\AgentProfileReader;
use App\Sessions\Data\ProfileSnapshot;
use App\Sessions\Exceptions\ProfileMissing;
use App\Sessions\Support\StartProfileKey;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Profiles\Commands\OpenProfileDrafts\OpenProfileDraftsCommand;
use Domain\Profiles\Commands\Support\ProfileCommandHandler;
use Domain\Profiles\Data\ActivatedProfile;
use Domain\Profiles\Data\ProfileActivation;
use Domain\Profiles\Data\ScriptDiff;
use Domain\Profiles\Dtos\DraftExpectation;
use Domain\Profiles\Dtos\ProfileDefinition;
use Domain\Profiles\Dtos\ProfileSettingsAmendment;
use Domain\Profiles\Enums\ProfileChangeType;
use Domain\Profiles\Exceptions\ProfileDraftRefused;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Models\ProfileDraft;
use Domain\Profiles\Models\ProfileRevision;
use Domain\Profiles\Queries\PolicyQuery;
use Domain\Profiles\Resolvers\ProfileDraftResolver;
use Domain\Profiles\Resolvers\ProfileResolver;
use Domain\Profiles\Scripts\ProfileScriptCompiler;
use Domain\Profiles\Support\ProfileProposal;
use Domain\Profiles\Support\ProposedProfile;
use Domain\Scripts\Data\CompiledScript;
use Domain\Scripts\Data\ScriptSource;
use Generator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * Resolves and checks the whole proposal before writing anything, then appends one revision per profile, every one
 * carrying the hash of the proposal it came from, and answers how each differs from the revision that was active.
 */
#[Atomic]
final readonly class ApplyProfileProposalHandler extends ProfileCommandHandler
{
    /**
     * @param  ProfileResolver<Collection<int, Profile>>  $profiles
     * @param  ProfileDraftResolver<Collection<int, ProfileDraft>>  $drafts
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Lock, Load('currentRevision')]
        #[Scoped(ProfileResolver::WITH_KEYS, 'profileKeys', ProfileResolver::IN_KEY_ORDER)]
        private ProfileResolver $profiles,

        #[Many, Lock, Load('currentRevision')]
        #[Scoped(ProfileDraftResolver::OF_PROFILES, 'profileKeys', ProfileDraftResolver::IN_PROFILE_ORDER)]
        private ProfileDraftResolver $drafts,

        // ----------[ Dependencies ]----------

        private PolicyQuery $resolver,
        private AgentProfileReader $reader,
        private PolicyCatalogue $catalogue,
        private ProfileScriptCompiler $scripts,

    ) {}

    /**
     * @return Generator<int, OpenProfileDraftsCommand, mixed, ProfileActivation>
     *
     * @throws ProfilePolicyRefused
     * @throws GrantNotRegistered
     */
    public function handle(ApplyProfileProposalCommand $command): Generator
    {
        $proposal = $command->proposal;
        $actor = $command->actor();

        $settings = $proposal->settings;

        if ($settings !== null) {
            return $this->amend($settings, $this->knownProfiles(), $actor);
        }

        yield new OpenProfileDraftsCommand(self::uniqueProfileKeys($proposal));

        $drafts = $this->drafts->resolve();

        return $this->activateProposal($proposal, $command->drafts, $drafts, $this->knownProfiles(), $actor);
    }

    /**
     * The profiles of the proposal's keys that exist, by key.
     *
     * @return Collection<string, Profile>
     */
    private function knownProfiles(): Collection
    {
        return $this->profiles->resolve()->keyBy(static fn (Profile $profile) => $profile->key->key);
    }

    /**
     * @param  Collection<string, Profile>  $known
     */
    private function amend(ProfileSettingsAmendment $amendment, Collection $known, ActorReference $author): ProfileActivation
    {
        $profile = self::knownProfile($known, $amendment->profile);
        $profile->assertHasRevision();
        $revision = $profile->currentRevision;
        $active = $revision->snapshot($amendment->profile);

        if ($this->hasStaleRevision($profile, $active, $amendment)) {
            throw ProfileDraftRefused::settingsChanged();
        }

        $definition = $amendment->definition($active);
        $definition->authorization->assertGrantableIn($this->catalogue);
        $source = $revision->script_source;
        $compiled = $this->scripts->compile($source, $definition);
        $change = $this->changeOf($definition, $known);
        $published = $this->publish($definition, $author, $change, new ScriptDiff($source, $source), $compiled, $known);
        $digest = hash('sha256', json_encode($amendment, JSON_THROW_ON_ERROR));

        return new ProfileActivation([$published], $digest);
    }

    /**
     * The profile of the key among the known ones; a key with no profile is refused.
     *
     * @param  Collection<string, Profile>  $known
     *
     * @throws ProfileMissing
     */
    private static function knownProfile(Collection $known, StartProfileKey $key): Profile
    {
        $profile = Option::fromValue($known->get($key->key));

        return $profile->getOrCall(static fn () => throw ProfileMissing::for($key));
    }

    /**
     * @param  Collection<int, ProfileDraft>  $drafts
     * @return list<ScriptSource>
     */
    private function draftSources(ProfileProposal $proposal, DraftExpectation $expected, Collection $drafts): array
    {
        $byProfile = $drafts->keyBy(static fn (ProfileDraft $draft) => (string) $draft->profile_key);
        $sources = [];

        foreach ($proposal->profiles as $profile) {
            $sources[] = $byProfile[$profile->key->key]->sourceAt($expected->revisionOf($profile->key));
        }

        return $sources;
    }

    /**
     * @param  Collection<string, Profile>  $known
     */
    private function publish(
        ProfileDefinition $definition,
        ActorReference $author,
        ProfileChangeType $change,
        ScriptDiff $diff,
        CompiledScript $script,
        Collection $known,
    ): ActivatedProfile {
        if ($this->hasNoChange($change, $diff)) {
            return $this->keptAsItIs($definition, $diff, $known);
        }

        $revision = $this->activateDefinition($definition, $author, $diff->after, $script, $known)->revision;

        $publishedChange = $change === ProfileChangeType::Unchanged && $diff->isChange()
            ? ProfileChangeType::Changed
            : $change;

        return new ActivatedProfile($definition->key, $revision, $publishedChange, $diff);
    }

    /**
     * A profile whose definition and script are both as its current revision says stays on that revision.
     *
     * @param  Collection<string, Profile>  $known
     */
    private function keptAsItIs(ProfileDefinition $definition, ScriptDiff $diff, Collection $known): ActivatedProfile
    {
        $profile = self::knownProfile($known, $definition->key);
        $profile->assertHasRevision();
        $current = $profile->currentRevision;

        return new ActivatedProfile($definition->key, $current->revision, ProfileChangeType::Unchanged, $diff);
    }

    /**
     * @param  Collection<string, Profile>  $known
     */
    private function changeOf(ProfileDefinition $definition, Collection $known): ProfileChangeType
    {
        if (! $this->reader->has($definition->key)) {
            return ProfileChangeType::Added;
        }

        $profile = self::knownProfile($known, $definition->key);

        if ($this->hasChangedDefinition($profile, $definition)) {
            return ProfileChangeType::Changed;
        }

        return ProfileChangeType::Unchanged;
    }

    /**
     * Appends the definition as the next revision of the profile with its key, making that profile first when the key
     * is new; a retired profile of that key is current again under the same identity.
     *
     * @param  Collection<string, Profile>  $known
     */
    private function activateDefinition(
        ProfileDefinition $definition,
        ActorReference $author,
        ScriptSource $source,
        CompiledScript $compiled,
        Collection $known,
    ): ProfileRevision {
        $existing = Option::fromValue($known->get($definition->key->key));
        $profile = $existing->getOrCall(static fn () => self::createdProfile($definition));

        $profile->activateAs($definition->label, $definition->description);
        $number = $profile->next_revision_number;
        $revision = $profile->createProfileRevision($definition, $author, $source, $compiled, $number);
        $profile->useRevision($revision);

        return $revision;
    }

    /**
     * The script source of each profile's current revision, by key; a key with no revision has none.
     *
     * @param  list<string>  $keys
     * @param  Collection<string, Profile>  $known
     * @return array<string, ScriptSource>
     */
    private function currentSources(array $keys, Collection $known): array
    {
        $sources = array_fill_keys($keys, ScriptSource::none());

        foreach ($known as $key => $profile) {
            $revision = Option::fromValue($profile->currentRevision);

            $sources[$key] = $revision->map(static fn (ProfileRevision $current) => $current->script_source)
                ->getOrElse(ScriptSource::none());
        }

        return $sources;
    }

    /**
     * The proposal's profile keys; a key named twice is refused.
     *
     * @return list<string>
     */
    private static function uniqueProfileKeys(ProfileProposal $proposal): array
    {
        $keys = array_map(fn (ProposedProfile $profile) => $profile->key->key, $proposal->profiles);

        $unique = array_unique($keys);
        $repeatedKeys = array_diff_assoc($keys, $unique);

        foreach ($repeatedKeys as $index => $repeated) {
            throw ProfilePolicyRefused::repeatedKey($proposal->profiles[$index]->key);
        }

        return $keys;
    }

    /** @return list<ProfileDefinition> */
    private function grantableDefinitions(ProfileProposal $proposal, string $digest): array
    {
        $definitions = array_map(
            fn (ProposedProfile $profile) => $this->resolver->resolve($proposal, $profile, $digest),
            $proposal->profiles,
        );

        foreach ($definitions as $definition) {
            $definition->authorization->assertGrantableIn($this->catalogue);
        }

        return $definitions;
    }

    /**
     * @param  list<ProfileDefinition>  $definitions
     * @param  list<ScriptSource>  $sources
     * @param  list<string>  $keys
     * @param  Collection<string, Profile>  $known
     */
    private function activateDefinitions(
        array $definitions,
        array $sources,
        array $keys,
        Collection $known,
        ActorReference $actor,
        string $digest,
    ): ProfileActivation {
        $changes = array_map(fn (ProfileDefinition $definition) => $this->changeOf($definition, $known), $definitions);
        $current = $this->currentSources($keys, $known);

        $compiled = array_map(
            fn (
                ProfileDefinition $definition,
                ScriptSource $source,
            ) => $this->scripts->compile($source, $definition),
            $definitions,
            $sources,
        );

        $profiles = array_map(
            fn (
                ProfileDefinition $definition,
                ProfileChangeType $change,
                ScriptSource $source,
                CompiledScript $script,
            ) => $this->publish(
                $definition,
                $actor,
                $change,
                new ScriptDiff($current[$definition->key->key], $source),
                $script,
                $known,
            ),
            $definitions,
            $changes,
            $sources,
            $compiled,
        );

        return new ProfileActivation($profiles, $digest);
    }

    private static function createdProfile(ProfileDefinition $definition): Profile
    {
        return Profile::create($definition->key, $definition->label, $definition->description);
    }

    /**
     * @param  Collection<int, ProfileDraft>  $drafts
     * @param  Collection<string, Profile>  $known
     */
    private function activateProposal(
        ProfileProposal $proposal,
        DraftExpectation $expected,
        Collection $drafts,
        Collection $known,
        ActorReference $actor,
    ): ProfileActivation {
        $encoded = json_encode($proposal, JSON_THROW_ON_ERROR);
        $digest = hash('sha256', $encoded);
        $keys = self::uniqueProfileKeys($proposal);

        $sources = $this->draftSources($proposal, $expected, $drafts);

        $definitions = $this->grantableDefinitions($proposal, $digest);

        return $this->activateDefinitions($definitions, $sources, $keys, $known, $actor, $digest);
    }

    private function hasStaleRevision(
        Profile $profile,
        ProfileSnapshot $active,
        ProfileSettingsAmendment $amendment,
    ): bool {
        return $profile->isRetired() || $active->revision !== $amendment->expectedRevision;
    }

    private function hasNoChange(
        ProfileChangeType $change,
        ScriptDiff $diff,
    ): bool {
        return $change === ProfileChangeType::Unchanged && ! $diff->isChange();
    }

    private function hasChangedDefinition(
        Profile $profile,
        ProfileDefinition $definition,
    ): bool {
        return $profile->label !== $definition->label || (string) $profile->description !== $definition->description
            || $definition->differsFrom($this->reader->snapshotFor($definition->key));
    }
}
