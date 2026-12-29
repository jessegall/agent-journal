<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Projects\Contracts\OwnCopySource;
use Domain\Projects\Dto\CopySetup;
use Domain\Projects\Dto\HeldProjects;

/**
 * Says which setup commands an agent's own copy of its project needs.
 */
final readonly class CopySetupReader
{
    public function __construct(private Journal $journal) {}

    /**
     * The setup of the agent's own copy; none for a project without setup commands, which reads nothing more, and for an
     * agent without a copy of its own.
     *
     * @param  HeldProjects  $held
     * @param  string  $actorId
     * @return Option<CopySetup>
     */
    public function setupFor(HeldProjects $held, string $actorId): Option
    {
        foreach ($held->worked as $project) {
            foreach ($project->prepare_command as $command) {
                return $held->copyId
                    ->orElse($this->copyOutsideVolumes($actorId))
                    ->map(static fn (string $copyId): CopySetup => new CopySetup($copyId, $command, __('projects.copy_setup.name')));
            }
        }

        return new None();
    }

    /**
     * The copy an extension names for the agent.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    private function copyOutsideVolumes(string $actorId): Option
    {
        foreach ($this->journal->extensions()->implementing(OwnCopySource::class)->make() as $source) {
            foreach ($source->ownCopyOf($actorId) as $copyId) {
                return new Some($copyId);
            }
        }

        return new None();
    }
}
