<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Closure;
use Domain\Projects\Contracts;
use Domain\Projects\Contracts\LinkedFolderReader;
use Domain\Projects\Dto\FilesPlace;
use Domain\Projects\Dto\LinkedFolder;
use Domain\Projects\Dto\ProjectAnswer;
use Domain\Projects\Dto\ProjectQuestion;
use Domain\Projects\Enums\LinkedFolderState;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Enums\ProjectReadRefusal;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Models\ProjectStorage;
use Override;

/**
 * Reads the folder a project is linked to, or else its files in the Docker of the agents; a copy where its agent works.
 */
final readonly class ProjectFileReader implements Contracts\ProjectFileReader
{
    public function __construct(
        private Journal $journal,
        private DockerFileReader $docker,
        private ListedPlaces $listed,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(FilesPlace $place, ProjectQuestion $question): ProjectAnswer
    {
        if ($question->type->isSearch()) {
            $this->listed->note($place);
        }

        return $this->answerFrom($place, $question)->toQuestion($question);
    }

    /**
     * Hands a reader that runs already what changed; nothing is started for it, as one that starts lists anew.
     */
    public function tell(FilesPlace $place, ProjectQuestion $question): void
    {
        foreach ($place->agentActorId as $agentActorId) {
            $this->tellCopy($place, $agentActorId, $question);

            return;
        }

        foreach (Project::findById($place->projectId) as $project) {
            $this->tellProject($project->holdingProject(), $question);
        }
    }

    /**
     * What the reader of the place answers; where it reads is found once by this reader, which each job makes anew.
     */
    private function answerFrom(FilesPlace $place, ProjectQuestion $question): ProjectAnswer
    {
        $source = once(fn (): Closure => $this->sourceOf($place));

        return $source($question);
    }

    /**
     * What answers questions about the files of the place.
     *
     * @param  FilesPlace  $place
     * @return Closure(ProjectQuestion): ProjectAnswer
     */
    private function sourceOf(FilesPlace $place): Closure
    {
        foreach ($place->agentActorId as $agentActorId) {
            return $this->copySourceOf($place, $agentActorId);
        }

        return Project::findById($place->projectId)
            ->map(fn (Project $project): Closure => $this->projectSourceOf($project->holdingProject()))
            ->getOrCall(fn (): Closure => $this->refusing(ProjectReadRefusal::WithoutFiles));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function folderOf(string $projectId): FilesPlace
    {
        return FilesPlace::ofProject($projectId);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function copyOf(string $projectId, string $agentActorId): Option
    {
        foreach (self::checkoutOf($projectId, $agentActorId) as $checkout) {
            return new Some(FilesPlace::ofCopy($projectId, $agentActorId, $checkout->branch));
        }

        foreach ($this->copyOnMachine($agentActorId) as $copy) {
            return new Some(FilesPlace::ofCopy($projectId, $agentActorId, $copy->branch));
        }

        return new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function hasProgram(): bool
    {
        return $this->linkedReader()->filter(static fn (LinkedFolderReader $reader): bool => $reader->hasProgram())->isDefined();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function programSignals(): array
    {
        return $this->linkedReader()
            ->map(static fn (LinkedFolderReader $reader): array => $reader->programSignals())
            ->getOrElse([]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fetchProgramAgain(): void
    {
        foreach ($this->linkedReader() as $reader) {
            $reader->fetchProgramAgain();
        }
    }

    /**
     * Notifies the reader of the agent's copy.
     */
    private function tellCopy(FilesPlace $place, string $agentActorId, ProjectQuestion $question): void
    {
        foreach (self::checkoutOf($place->projectId, $agentActorId) as $checkout) {
            if ($checkout->status->is(ProjectCheckoutStatus::Ready)) {
                $this->docker->tell($checkout->storage->asResource(), $question);
            }

            return;
        }

        foreach ($this->copyOnMachine($agentActorId) as $copy) {
            $this->tellLinked($copy, $question);
        }
    }

    /**
     * Notifies the reader of the project's own files.
     */
    private function tellProject(Project $project, ProjectQuestion $question): void
    {
        foreach ($project->confirmedFolder() as $folder) {
            $this->tellLinked($folder, $question);

            return;
        }

        foreach ($project->firstReadySource() as $storage) {
            $this->docker->tell($storage->asResource(), $question);
        }
    }

    /**
     * Notifies the program that reads the folder, when one runs on its machine.
     */
    private function tellLinked(LinkedFolder $folder, ProjectQuestion $question): void
    {
        foreach ($this->linkedReader() as $reader) {
            $reader->ask($folder, $question);
        }
    }

    /**
     * What answers about the copy the agent works in now; one that is gone says so.
     *
     * @param  FilesPlace  $place
     * @param  string  $agentActorId
     * @return Closure(ProjectQuestion): ProjectAnswer
     */
    private function copySourceOf(FilesPlace $place, string $agentActorId): Closure
    {
        foreach (self::checkoutOf($place->projectId, $agentActorId) as $checkout) {
            return match ($checkout->status) {
                ProjectCheckoutStatus::Ready => $this->dockerSourceOf($checkout->storage),
                ProjectCheckoutStatus::Preparing => $this->refusing(ProjectReadRefusal::Preparing),
                default => $this->refusing(ProjectReadRefusal::CopyGone),
            };
        }

        foreach ($this->copyOnMachine($agentActorId) as $copy) {
            return $this->linkedSourceOf($copy, $place);
        }

        return $this->refusing(ProjectReadRefusal::CopyGone);
    }

    /**
     * The copy in Docker the agent works in; none while it works in the project's own folder.
     *
     * @param  string  $projectId
     * @param  string  $agentActorId
     * @return Option<ProjectCheckout>
     */
    private static function checkoutOf(string $projectId, string $agentActorId): Option
    {
        return ProjectCheckout::query()
            ->activeOf($agentActorId)
            ->forProjects([$projectId])
            ->with('storage')
            ->option()
            ->filterNot(static fn (ProjectCheckout $checkout): bool => $checkout->isInProjectFolder());
    }

    /**
     * The copy on a machine the agent works in.
     *
     * @param  string  $agentActorId
     * @return Option<LinkedFolder>
     */
    private function copyOnMachine(string $agentActorId): Option
    {
        return $this->linkedReader()
            ->flatMap(static fn (LinkedFolderReader $reader): Option => $reader->copyOf($agentActorId));
    }

    /**
     * What answers from where the files of the project are; one without files says so.
     *
     * @param  Project  $project
     * @return Closure(ProjectQuestion): ProjectAnswer
     */
    private function projectSourceOf(Project $project): Closure
    {
        foreach ($project->confirmedFolder() as $folder) {
            return $this->linkedSourceOf($folder, FilesPlace::ofProject($project->id));
        }

        foreach ($project->firstReadySource() as $storage) {
            return $this->dockerSourceOf($storage);
        }

        return $this->refusing(ProjectReadRefusal::WithoutFiles);
    }

    /**
     * What answers from the machine of the folder.
     *
     * @param  LinkedFolder  $folder
     * @param  FilesPlace  $place
     * @return Closure(ProjectQuestion): ProjectAnswer
     */
    private function linkedSourceOf(LinkedFolder $folder, FilesPlace $place): Closure
    {
        return $this->readLinked($folder, $place, ?);
    }

    /**
     * What answers from the files in Docker.
     *
     * @param  ProjectStorage  $storage
     * @return Closure(ProjectQuestion): ProjectAnswer
     */
    private function dockerSourceOf(ProjectStorage $storage): Closure
    {
        $stored = $storage->asResource();

        return $this->docker->ask($stored, ?);
    }

    /**
     * What answers every question with the reason there is nothing to read.
     *
     * @param  ProjectReadRefusal  $refusal
     * @return Closure(ProjectQuestion): ProjectAnswer
     */
    private function refusing(ProjectReadRefusal $refusal): Closure
    {
        return static fn (): ProjectAnswer => ProjectAnswer::refused($refusal);
    }

    /**
     * The answer from the machine of the folder, which starts the program that reads it when none runs there.
     */
    private function readLinked(LinkedFolder $folder, FilesPlace $place, ProjectQuestion $question): ProjectAnswer
    {
        foreach ($this->linkedReader() as $reader) {
            return $reader->ask($folder, $question)
                ->getOrCall(static fn (): ProjectAnswer => self::answerWhile($reader->start($folder), $place));
        }

        return ProjectAnswer::refused($place->refusalWhileAway());
    }

    /**
     * What reads folders on machines; none while no domain does.
     *
     * @return Option<LinkedFolderReader>
     */
    private function linkedReader(): Option
    {
        return $this->journal->extensions()->implementing(LinkedFolderReader::class)->makeFirst();
    }

    /**
     * The answer while the machine starts the program, or is away.
     */
    private static function answerWhile(LinkedFolderState $state, FilesPlace $place): ProjectAnswer
    {
        return match ($state) {
            LinkedFolderState::Preparing => ProjectAnswer::preparing(ProjectReadRefusal::ProgramUnavailable),
            LinkedFolderState::ProgramUnavailable => ProjectAnswer::refused(ProjectReadRefusal::ProgramUnavailable),
            LinkedFolderState::ServiceUnreachable => ProjectAnswer::refused(ProjectReadRefusal::ServiceUnreachable),
            LinkedFolderState::NotConnected => ProjectAnswer::refused($place->refusalWhileAway()),
        };
    }
}
