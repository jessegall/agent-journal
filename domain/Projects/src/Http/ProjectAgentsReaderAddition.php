<?php

declare(strict_types=1);

namespace Domain\Projects\Http;

use App\Engine\Actors\ActorResolver;
use App\Engine\Records\RecordReference;
use App\Engine\Records\RecordTypeRegistry;
use App\Http\Data\ReaderLineData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ReaderAddition;
use Domain\Projects\Data\ProjectCheckoutCardData;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Models\StorageLock;
use Override;

/**
 * The agents working in a project, added to its reader: each with its folder, its branch, whether it writes now and
 * Review for the files it changed.
 */
final readonly class ProjectAgentsReaderAddition implements ReaderAddition
{
    public function __construct(private RecordTypeRegistry $types, private ActorResolver $actors) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(RecordReaderData $reader, RecordReference $record): RecordReaderData
    {
        $isProject = $this->types->findClassOf($record->type)->getOrElse('') === Project::class;

        if (! $isProject) {
            return $reader;
        }

        return $this->withAgentsOf($reader, $record->id);
    }

    /**
     * The reader with a section of the agents working in the project, when there are any.
     */
    private function withAgentsOf(RecordReaderData $reader, string $projectId): RecordReaderData
    {
        $project = Project::query()->findOrFail($projectId);
        $checkouts = $project->allWorkingCheckouts()->all();

        if ($checkouts === []) {
            return $reader;
        }

        $lines = $this->linesOf($projectId, $checkouts);

        return $reader->withSection(__('projects.agents_reader_addition.section'), $lines);
    }

    /**
     * One line per checkout: the agent's name, where it works and what goes on.
     *
     * @param  array<int, ProjectCheckout>  $checkouts
     * @return list<ReaderLineData>
     */
    private function linesOf(string $projectId, array $checkouts): array
    {
        $actorIds = array_values(array_map(self::actorIdOf(...), $checkouts));
        $names = [];

        foreach ($this->actors->actorsOf($actorIds) as $actor) {
            $names[$actor->getKey()] = $actor->name();
        }

        $writerIds = StorageLock::query()->ofProject($projectId)->get()->pluck('actor_id')->all();
        $lines = [];

        foreach ($checkouts as $checkout) {
            $name = $names[$checkout->actor_id] ?? __('projects.agents_reader_addition.unknown_agent');
            $note = self::noteOf($checkout, in_array($checkout->actor_id, $writerIds, true));

            $lines[] = ReaderLineData::from([
                'text' => $name,
                'note' => $note,
                'action' => CheckoutChangesDialog::reviewActionOf($checkout),
            ]);
        }

        return $lines;
    }

    /**
     * Where the agent works, on which branch, and whether it writes now; a checkout that is not ready says so instead.
     */
    private static function noteOf(ProjectCheckout $checkout, bool $isWriting): string
    {
        $folder = ProjectCheckoutCardData::modeLabelOf($checkout->mode);
        $state = self::stateOf($checkout, $isWriting);

        return __('projects.agents_reader_addition.note', [
            'folder' => $folder,
            'branch' => $checkout->branch,
            'state' => $state,
        ]);
    }

    /**
     * Writing now or Not writing for a ready checkout, else its status.
     */
    private static function stateOf(ProjectCheckout $checkout, bool $isWriting): string
    {
        if ($checkout->status !== ProjectCheckoutStatus::Ready) {
            return $checkout->status->label();
        }

        if ($isWriting) {
            return __('projects.agents_reader_addition.writing');
        }

        return __('projects.agents_reader_addition.not_writing');
    }

    /**
     * The actor the checkout belongs to.
     */
    private static function actorIdOf(ProjectCheckout $checkout): string
    {
        return $checkout->actor_id;
    }
}
