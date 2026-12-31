<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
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
use Override;

/**
 * Reads the folder a project is linked to, or else its files in the Docker of the agents; a copy where its agent works.
 */
final readonly class ProjectFileReader implements Contracts\ProjectFileReader
{
    public function __construct(
        private Journal $journal,
        private DockerFileReader $docker,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(FilesPlace $place, ProjectQuestion $question): ProjectAnswer
    {
        foreach ($place->agentActorId as $agentActorId) {
            return $this->readCopy($place, $agentActorId, $question);
        }

        return Project::findById($place->projectId)
            ->map(fn (Project $project): ProjectAnswer => $this->readFrom($project->holdingProject(), $question))
            ->getOrCall(static fn (): ProjectAnswer => ProjectAnswer::refused(ProjectReadRefusal::WithoutFiles));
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
     * The answer from the copy the agent works in now; one that is gone says so.
     */
    private function readCopy(FilesPlace $place, string $agentActorId, ProjectQuestion $question): ProjectAnswer
    {
        foreach (self::checkoutOf($place->projectId, $agentActorId) as $checkout) {
            return match ($checkout->status) {
                ProjectCheckoutStatus::Ready => $this->docker->ask($checkout->storage->asResource(), $question),
                ProjectCheckoutStatus::Preparing => ProjectAnswer::refused(ProjectReadRefusal::Preparing),
                default => ProjectAnswer::refused(ProjectReadRefusal::CopyGone),
            };
        }

        foreach ($this->copyOnMachine($agentActorId) as $copy) {
            return $this->readLinked($copy, $place, $question);
        }

        return ProjectAnswer::refused(ProjectReadRefusal::CopyGone);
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
     * The answer from where the files of the project are; one without files says so.
     */
    private function readFrom(Project $project, ProjectQuestion $question): ProjectAnswer
    {
        foreach ($project->confirmedFolder() as $folder) {
            return $this->readLinked($folder, FilesPlace::ofProject($project->id), $question);
        }

        foreach ($project->firstReadySource() as $storage) {
            return $this->docker->ask($storage->asResource(), $question);
        }

        return ProjectAnswer::refused(ProjectReadRefusal::WithoutFiles);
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
        return ProjectAnswer::refused(match ($state) {
            LinkedFolderState::Preparing => ProjectReadRefusal::Preparing,
            LinkedFolderState::NotConnected => $place->refusalWhileAway(),
        });
    }
}
