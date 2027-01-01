<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Artifacts\Contracts\ArtifactProjectSource;
use Domain\Artifacts\Dto\ChosenSystem;
use Domain\Artifacts\Dto\SystemInForce;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Enums\SystemSource;
use Domain\Artifacts\Exceptions\ArtifactRefused;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactSystemChoice;

/**
 * Says which design system counts: the one that is named, else the one of the project, else that of the journal. A
 * choice holds only while who made it may still see the design system.
 */
final readonly class DesignSystemsInForce
{
    public function __construct(private ActorResolver $actors, private Journal $journal) {}

    /**
     * The one a person chose somewhere and was named; none when nothing holds for it.
     *
     * @param  string  $systemId
     * @return Option<SystemInForce>
     */
    public function named(string $systemId): Option
    {
        $choices = ArtifactSystemChoice::query()->forSystem($systemId)->orderByDesc('version')->orderBy('id')
            ->inParts();

        // What holds depends on who chose and which version, so each pair is asked once.
        $asked = [];

        foreach ($choices as $choice) {
            $pair = "{$choice->chosen_by}@{$choice->version}";

            if (isset($asked[$pair])) {
                continue;
            }

            $asked[$pair] = true;

            $found = $this->held($choice, SystemSource::Named);

            if ($found->isDefined()) {
                return $found;
            }
        }

        return new None();
    }

    /**
     * The named system as it counts; refused for one nobody chose.
     *
     * @param  string  $systemId
     * @return SystemInForce
     */
    public function requireNamed(string $systemId): SystemInForce
    {
        return $this->named($systemId)->getOrThrow(ArtifactRefused::systemNotChosen());
    }

    /**
     * The named one as it counts for the project: as chosen there or for the journal, else as chosen anywhere.
     *
     * @param  string  $systemId
     * @param  Option<string>  $projectKey
     * @return Option<SystemInForce>
     */
    public function namedFor(string $systemId, Option $projectKey = new None()): Option
    {
        $counting = $this->forProject($projectKey)
            ->filter(static fn (SystemInForce $found): bool => $found->system->id === $systemId);

        if ($counting->isDefined()) {
            return $counting;
        }

        return $this->named($systemId);
    }

    /**
     * The named one as it counts for the project; refused for one nobody chose.
     *
     * @param  string  $systemId
     * @param  Option<string>  $projectKey
     * @return SystemInForce
     */
    public function requireNamedFor(string $systemId, Option $projectKey = new None()): SystemInForce
    {
        return $this->namedFor($systemId, $projectKey)->getOrThrow(ArtifactRefused::systemNotChosen());
    }

    /**
     * Each choice that holds, with the key of the project it is for; none for the one of the journal.
     *
     * @return list<ChosenSystem>
     */
    public function chosen(): array
    {
        $chosen = [];
        $held = [];

        foreach (ArtifactSystemChoice::query()->inParts() as $choice) {
            $project = $choice->projectKey();

            if ($project->isDefined() && ! $this->areProjectsOn()) {
                continue;
            }

            $source = $project->isDefined() ? SystemSource::Project : SystemSource::Journal;
            // Who chose which version decides whether it holds, so each such choice is looked at once.
            $pair = "{$choice->chosen_by}@{$choice->artifact_id}@{$choice->version}";

            $held[$pair] ??= $this->held($choice, $source);

            foreach ($held[$pair] as $found) {
                $isApproved = $choice->hasApprovedRules();

                $inForce = new SystemInForce($found->system, $choice->version, $isApproved, $source);

                $chosen[] = new ChosenSystem($inForce, $project);
            }
        }

        $versions = array_map(static fn (ChosenSystem $choice): int => $choice->found->version, $chosen);

        array_multisort($versions, SORT_DESC, $chosen);

        return $chosen;
    }

    /**
     * The names by their keys of those of the projects that there are; none when the journal has no projects.
     *
     * @param  list<string>  $keys
     * @return array<string, string>
     */
    public function projectNames(array $keys): array
    {
        $names = [];

        foreach ($this->journal->extensions()->implementing(ArtifactProjectSource::class)->make() as $source) {
            $names += $source->names($keys);
        }

        return $names;
    }

    /**
     * The one of the project, else that of the journal; none when neither holds.
     *
     * @param  Option<string>  $projectKey
     * @return Option<SystemInForce>
     */
    public function forProject(Option $projectKey = new None()): Option
    {
        $isNextInRow = false;

        foreach ($projectKey as $key) {
            $scope = ArtifactSystemChoice::scopeOfProject($key);

            foreach (ArtifactSystemChoice::query()->inScope($scope)->get() as $choice) {
                $found = $this->heldForProject($choice);

                if ($found->isDefined()) {
                    return $found;
                }

                $isNextInRow = true;
            }
        }

        foreach (ArtifactSystemChoice::query()->inScope(ArtifactSystemChoice::JOURNAL)->get() as $choice) {
            return $this->held($choice, SystemSource::Journal, $isNextInRow);
        }

        return new None();
    }

    /**
     * The version of the design system the actor may read, once a person said yes to it, because it counts for the
     * actor: in the project, in the journal, or for a design the actor made with it; none when it does not.
     *
     * @param  Actor  $actor
     * @param  string  $systemId
     * @param  Option<string>  $projectKey
     * @return Option<int>
     */
    public function openedTo(Actor $actor, string $systemId, Option $projectKey = new None()): Option
    {
        $counting = $this->forProject($projectKey)
            ->filter(static fn (SystemInForce $found): bool => $found->system->id === $systemId && $found->isApproved);

        foreach ($counting as $found) {
            return new Some($found->version);
        }

        $made = Artifact::query()->forActor($actor)->where('system_artifact_id', $systemId)
            ->orderByDesc('system_version')->value('system_version');

        if ($made === null || $this->named($systemId)->isEmpty() || ! $this->hasYes($systemId, (int) $made)) {
            return new None();
        }

        return new Some((int) $made);
    }

    /**
     * Whether a person said yes to the version somewhere.
     */
    private function hasYes(string $systemId, int $version): bool
    {
        return ArtifactSystemChoice::query()->forSystem($systemId)->approvedAt($version)->exists();
    }

    /**
     * What the choice gives, while the design system and the version are there and its chooser may see it.
     *
     * @param  ArtifactSystemChoice  $choice
     * @param  SystemSource  $source
     * @param  bool  $isNextInRow
     * @return Option<SystemInForce>
     */
    private function held(ArtifactSystemChoice $choice, SystemSource $source, bool $isNextInRow = false): Option
    {
        return $this->actors->findActor($choice->chosen_by)
            ->flatMap($this->heldBy(?, $choice, $source, $isNextInRow));
    }

    /**
     * What the choice gives its chooser; none once the system or the version is gone or hidden from them.
     *
     * @param  Actor  $chooser
     * @param  ArtifactSystemChoice  $choice
     * @param  SystemSource  $source
     * @param  bool  $isNextInRow
     * @return Option<SystemInForce>
     */
    private function heldBy(
        Actor $chooser,
        ArtifactSystemChoice $choice,
        SystemSource $source,
        bool $isNextInRow = false,
    ): Option {
        $system = Artifact::query()->visibleTo($chooser)->forType(ArtifactType::System)
            ->whereKey($choice->artifact_id)->first();

        if ($system === null || $system->versions()->numbered($choice->version)->doesntExist()) {
            return new None();
        }

        return new Some(new SystemInForce(
            $system,
            $choice->version,
            $choice->hasApprovedRules(),
            $source,
            $isNextInRow,
        ));
    }

    /**
     * Whether the journal has projects now.
     */
    private function areProjectsOn(): bool
    {
        return $this->journal->extensions()->implementing(ArtifactProjectSource::class)->make() !== [];
    }

    /**
     * The system held for the project, when projects are on.
     *
     * @param  ArtifactSystemChoice  $choice
     * @return Option<SystemInForce>
     */
    private function heldForProject(ArtifactSystemChoice $choice): Option
    {
        if (! $this->areProjectsOn()) {
            return new None();
        }

        return $this->held($choice, SystemSource::Project);
    }
}
