<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\ApplyProfileProposal;

use App\Access\Contracts\PolicyCatalogue;
use App\Access\Exceptions\GrantNotRegistered;
use App\Access\Exceptions\ProfilePolicyRefused;
use App\Actors\ActorReference;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Sessions\Contracts\AgentProfileReader;
use App\Sessions\Data\ProfileSnapshot;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Profiles\Commands\OpenProfileDrafts\OpenProfileDraftsCommand;
use Domain\Profiles\Data\ActivatedProfile;
use Domain\Profiles\Data\ProfileActivation;
use Domain\Profiles\Data\ScriptDiff;
use Domain\Profiles\Dtos\DraftExpectation;
use Domain\Profiles\Dtos\ProfileDefinition;
use Domain\Profiles\Dtos\ProfileSettingsAmendment;
use Domain\Profiles\Enums\ProfileChangeType;
use Domain\Profiles\Exceptions\ProfileDraftRefused;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Models\ProfileRevision;
use Domain\Profiles\Queries\PolicyQuery;
use Domain\Profiles\Resolvers\ProfileDraftResolver;
use Domain\Profiles\Resolvers\ProfileResolver;
use Domain\Profiles\Resolvers\Scopes\ProfileKeyScope;
use Domain\Profiles\Scripts\ProfileScriptCompiler;
use Domain\Profiles\Support\ProfileProposal;
use Domain\Profiles\Support\ProposedProfile;
use Domain\Scripts\Data\CompiledScript;
use Domain\Scripts\Data\ScriptSource;
use Generator;
use PhpOption\Option;

/**
 * Resolves and checks the whole proposal before writing anything, then appends one revision per profile, every one
 * carrying the hash of the proposal it came from, and answers how each differs from the revision that was active.
 */
#[Atomic]
final readonly class ApplyProfileProposalHandler implements CommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ProfileResolver $profile,

        #[Resolver]
        private ProfileDraftResolver $draft,

        // ----------[ Dependencies ]----------

        private PolicyQuery $resolver,
        private AgentProfileReader $profiles,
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

        if ($proposal->settings !== null) {
            return $this->amend($proposal->settings, $actor);
        }

        yield new OpenProfileDraftsCommand(self::profileKeys($proposal));

        return $this->activateProposal($proposal, $command->drafts, $actor);
    }

    private function amend(ProfileSettingsAmendment $amendment, ActorReference $author): ProfileActivation
    {
        $profile = $this->profile->withScope(new ProfileKeyScope($amendment->profile))->locked()->one()->resolve();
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
        $change = $this->changeOf($definition);
        $published = $this->publish($definition, $author, $change, new ScriptDiff($source, $source), $compiled);
        $digest = hash('sha256', json_encode($amendment, JSON_THROW_ON_ERROR));

        return new ProfileActivation([$published], $digest);
    }

    /**
     * @param  list<string>  $keys
     * @return list<ScriptSource>
     */
    private function draftSources(ProfileProposal $proposal, DraftExpectation $expected, array $keys): array
    {
        $drafts = $this->draft->lockedForProfiles($keys)->resolve();
        $sources = [];

        foreach ($proposal->profiles as $profile) {
            $sources[] = $drafts[$profile->key->key]->sourceAt($expected->revisionOf($profile->key));
        }

        return $sources;
    }

    private function publish(
        ProfileDefinition $definition,
        ActorReference $author,
        ProfileChangeType $change,
        ScriptDiff $diff,
        CompiledScript $script,
    ): ActivatedProfile {
        if ($this->hasNoChange($change, $diff)) {
            return $this->keptAsItIs($definition, $diff);
        }

        $revision = $this->activateDefinition($definition, $author, $diff->after, $script)->revision;

        $publishedChange = $change === ProfileChangeType::Unchanged && $diff->isChange()
            ? ProfileChangeType::Changed
            : $change;

        return new ActivatedProfile($definition->key, $revision, $publishedChange, $diff);
    }

    /**
     * A profile whose definition and script are both as its current revision says stays on that revision.
     */
    private function keptAsItIs(ProfileDefinition $definition, ScriptDiff $diff): ActivatedProfile
    {
        $profile = $this->profile->withScope(new ProfileKeyScope($definition->key))->one()->resolve();
        $profile->assertHasRevision();
        $current = $profile->currentRevision;

        return new ActivatedProfile($definition->key, $current->revision, ProfileChangeType::Unchanged, $diff);
    }

    private function changeOf(ProfileDefinition $definition): ProfileChangeType
    {
        if (! $this->profiles->has($definition->key)) {
            return ProfileChangeType::Added;
        }

        $profile = $this->profile->withScope(new ProfileKeyScope($definition->key))->one()->resolve();

        if ($this->hasChangedDefinition($profile, $definition)) {
            return ProfileChangeType::Changed;
        }

        return ProfileChangeType::Unchanged;
    }

    /**
     * Appends the definition as the next revision of the profile with its key, making that profile first when the key
     * is new; a retired profile of that key is current again under the same identity.
     */
    private function activateDefinition(
        ProfileDefinition $definition,
        ActorReference $author,
        ScriptSource $source,
        CompiledScript $compiled,
    ): ProfileRevision {
        $known = $this->profile->withScope(new ProfileKeyScope($definition->key))->locked()->optional()->resolve();
        $profile = $known->getOrCall(fn () => self::createdProfile($definition));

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
     * @return array<string, ScriptSource>
     */
    private function currentSources(array $keys): array
    {
        $sources = array_fill_keys($keys, ScriptSource::none());

        foreach ($this->profile->withKeysAndRevisions($keys)->many()->resolve() as $profile) {
            $revision = Option::fromValue($profile->currentRevision);

            $sources[$profile->key->key] = $revision->map(static fn (ProfileRevision $current) => $current->script_source)
                ->getOrElse(ScriptSource::none());
        }

        return $sources;
    }

    /** @return list<string> */
    private static function profileKeys(ProfileProposal $proposal): array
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
     */
    private function activateDefinitions(
        array $definitions,
        array $sources,
        array $keys,
        ActorReference $actor,
        string $digest,
    ): ProfileActivation {
        $changes = array_map($this->changeOf(...), $definitions);
        $author = $actor;
        $current = $this->currentSources($keys);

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
                $author,
                $change,
                new ScriptDiff($current[$definition->key->key], $source),
                $script,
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

    private function activateProposal(ProfileProposal $proposal, DraftExpectation $drafts, ActorReference $actor): ProfileActivation
    {
        $encoded = json_encode($proposal, JSON_THROW_ON_ERROR);
        $digest = hash('sha256', $encoded);
        $keys = self::profileKeys($proposal);

        $sources = $this->draftSources($proposal, $drafts, $keys);

        $definitions = $this->grantableDefinitions($proposal, $digest);

        return $this->activateDefinitions($definitions, $sources, $keys, $actor, $digest);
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
            || $definition->differsFrom($this->profiles->snapshotFor($definition->key));
    }
}
