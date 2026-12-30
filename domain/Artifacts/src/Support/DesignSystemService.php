<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Actors\UserActorType;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\QueryLimit;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Artifacts\Contracts\ArtifactProjectSource;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Exceptions\ArtifactRefused;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactSystemChoice;

/**
 * Sets and reads what a person chose for the journal or a project, and says which of those the person may change.
 */
final readonly class DesignSystemService
{
    public function __construct(
        private JournalOwners $owners,
        private Journal $journal,
        private UserActorType $users,
    ) {}

    /**
     * Chooses the system for the scope, or ends the choice there when none is named. Refused to who may not choose
     * there.
     *
     * @param  string  $scope
     * @param  Actor  $person
     * @param  Option<string>  $systemId
     * @return void
     */
    public function choose(string $scope, Actor $person, Option $systemId = new None()): void
    {
        if (! $this->mayChooseFor($scope, $person)) {
            throw ArtifactRefused::mayNotChoose();
        }

        foreach ($systemId as $id) {
            ArtifactSystemChoice::choose($scope, $this->choosable($person, $id), $person->actorId());

            return;
        }

        $choices = ArtifactSystemChoice::query()->inScope($scope)->get();
        $systems = Artifact::query()->whereKey($choices->pluck('artifact_id')->all())->get()->keyBy('id');

        foreach ($choices as $choice) {
            $choice->withdraw($systems->sole('id', $choice->artifact_id));
        }
    }

    /**
     * Every choice of the system, read in parts.
     *
     * @param  string  $artifactId
     * @return list<ArtifactSystemChoice>
     */
    public function allOf(string $artifactId): array
    {
        $choices = ArtifactSystemChoice::query()->forSystem($artifactId)->inPartsById();

        return iterator_to_array($choices, false);
    }

    /**
     * The choices of the system that the person may change.
     *
     * @param  Actor  $person
     * @param  string  $artifactId
     * @return list<ArtifactSystemChoice>
     */
    public function changeableBy(Actor $person, string $artifactId): array
    {
        return $this->changeableAmong($person, $this->allOf($artifactId));
    }

    /**
     * Those of the choices that the person may change, with the projects asked for in parts.
     *
     * @param  Actor  $person
     * @param  list<ArtifactSystemChoice>  $choices
     * @return list<ArtifactSystemChoice>
     */
    public function changeableAmong(Actor $person, array $choices): array
    {
        $changeable = [];

        foreach (array_chunk($choices, QueryLimit::RECORD_LIMIT) as $part) {
            $keys = [];

            foreach ($part as $choice) {
                foreach ($choice->projectKey() as $key) {
                    $keys[] = $key;
                }
            }

            $managed = array_flip($this->managedProjects($person, $keys));

            foreach ($part as $choice) {
                $isManaged = $choice->projectKey()
                    ->map(static fn (string $key): bool => isset($managed[$key]))
                    ->getOrCall(fn (): bool => $this->maySetJournal($person));

                if ($isManaged) {
                    $changeable[] = $choice;
                }
            }
        }

        return $changeable;
    }

    /**
     * The choices of the system that the person may move on to its newest version, which is the one the page showed;
     * refused when there is none, or when a newer version came in between.
     *
     * @param  Actor  $person
     * @param  Artifact  $system
     * @param  int  $version
     * @return list<ArtifactSystemChoice>
     */
    public function requireMovableTo(Actor $person, Artifact $system, int $version): array
    {
        if ($version !== $system->version) {
            throw ArtifactRefused::newerVersion($system->version);
        }

        $choices = $this->changeableBy($person, $system->id);

        if ($choices === []) {
            throw ArtifactRefused::notYourSystem();
        }

        return $choices;
    }

    /**
     * The choices of this version of the system that the person may change; refused when there is none.
     *
     * @param  Actor  $person
     * @param  string  $artifactId
     * @param  int  $version
     * @return list<ArtifactSystemChoice>
     */
    public function requireChangeableAt(Actor $person, string $artifactId, int $version): array
    {
        $choices = array_values(array_filter(
            $this->changeableBy($person, $artifactId),
            static fn (ArtifactSystemChoice $choice): bool => $choice->version === $version,
        ));

        if ($choices === []) {
            throw ArtifactRefused::notYourSystem();
        }

        return $choices;
    }

    /**
     * Whether the person may choose for the journal.
     */
    public function maySetJournal(Actor $person): bool
    {
        return $this->owners->includes($person);
    }

    /**
     * Whether the person may choose for the project; never without projects, and never an agent.
     */
    public function maySetProject(Actor $person, string $projectKey): bool
    {
        return $this->managedProjects($person, [$projectKey]) !== [];
    }

    /**
     * Whether the actor may choose for the scope: an owner for the journal, a user for a project.
     */
    private function mayChooseFor(string $scope, Actor $actor): bool
    {
        if ($scope === ArtifactSystemChoice::JOURNAL) {
            return $this->maySetJournal($actor);
        }

        return $this->users->includes($actor);
    }

    /**
     * The design system of the id that the person may choose: one with a version that the person sees.
     */
    private function choosable(Actor $person, string $id): Artifact
    {
        return Artifact::query()->visibleTo($person)->forType(ArtifactType::System)->where('version', '>', 0)
            ->whereKey($id)->firstOr(fn (): never => throw ArtifactRefused::noSystem());
    }

    /**
     * Those of the projects the person may choose for.
     *
     * @param  Actor  $person
     * @param  list<string>  $keys
     * @return list<string>
     */
    private function managedProjects(Actor $person, array $keys): array
    {
        if ($keys === [] || ! $this->users->includes($person)) {
            return [];
        }

        foreach ($this->journal->extensions()->implementing(ArtifactProjectSource::class)->make() as $source) {
            return $source->managedAmong($person, $keys);
        }

        return [];
    }
}
