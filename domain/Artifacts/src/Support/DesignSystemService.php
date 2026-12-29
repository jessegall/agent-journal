<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Actors\UserActorType;
use App\Engine\Domains\Contracts\Journal;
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

        foreach (ArtifactSystemChoice::query()->inScope($scope)->get() as $choice) {
            $choice->withdraw(Artifact::query()->findOrFail($choice->artifact_id));
        }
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
        return array_values(array_filter(
            ArtifactSystemChoice::query()->forSystem($artifactId)->limit(ArtifactLimits::CHOICE_LIMIT)->get()->all(),
            $this->mayChange($person, ?),
        ));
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
        if (! $this->users->includes($person)) {
            return false;
        }

        foreach ($this->journal->extensions()->implementing(ArtifactProjectSource::class)->make() as $source) {
            if ($source->isManagedBy($person, $projectKey)) {
                return true;
            }
        }

        return false;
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
            ->whereKey($id)->first() ?? throw ArtifactRefused::noSystem();
    }

    /**
     * Whether the person may change the choice.
     *
     * @param  Actor  $person
     * @param  ArtifactSystemChoice  $choice
     * @return bool
     */
    private function mayChange(Actor $person, ArtifactSystemChoice $choice): bool
    {
        if ($choice->scope === ArtifactSystemChoice::JOURNAL) {
            return $this->maySetJournal($person);
        }

        return $choice->projectKey()
            ->map($this->maySetProject($person, ?))
            ->getOrElse(false);
    }
}
