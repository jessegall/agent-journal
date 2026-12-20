<?php

declare(strict_types=1);

namespace Domain\Projects\Http;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Records\RecordReference;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderLineData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ReaderExtension;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Events\ProjectEvent;
use Domain\Projects\Events\StorageLockEvent;
use Domain\Projects\Http\Dialogs\CheckoutChangesDialog;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Models\StorageLock;
use Override;

/**
 * The agents working in a project, added to its reader: each with its folder, its branch, whether it writes now and
 * Review for the files it changed.
 */
final readonly class ProjectAgentsReaderExtension implements ReaderExtension
{
    public function __construct(private ActorNameReader $names) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(RecordReaderData $reader, RecordReference $record): RecordReaderData
    {
        if ($record->isOf(Project::class)) {
            return $this->withAgentsOf($reader, $record->id);
        }

        return $reader;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(RecordReference $record): array
    {
        if ($record->isOf(Project::class)) {
            return [ProjectEvent::class, StorageLockEvent::class];
        }

        return [];
    }

    /**
     * The reader with a section of the agents working in the project, when there are any.
     */
    private function withAgentsOf(RecordReaderData $reader, string $projectId): RecordReaderData
    {
        $project = Project::query()->findOrFail($projectId);
        $checkouts = $project->allWorkingCheckouts()->all();
        $lines = [...$this->linesOf($projectId, $checkouts), ...$this->folderAgentLinesOf($project)];

        if ($lines === []) {
            return $reader;
        }

        return $reader->withFactSection(__('projects.agents_reader_extension.section'), $lines);
    }

    /**
     * One line per checkout: the agent's name, with where it works and what goes on under it.
     *
     * @param  string  $projectId
     * @param  array<int, ProjectCheckout>  $checkouts
     * @return list<ReaderLineData>
     */
    private function linesOf(string $projectId, array $checkouts): array
    {
        $actorIds = array_values(array_map(self::actorIdOf(...), $checkouts));
        $names = $this->names->namesOf($actorIds);

        $writerIds = StorageLock::queryUnder(Project::query()->whereKey($projectId))->pluck('actor_id')->all();
        $lines = [];

        foreach ($checkouts as $checkout) {
            $name = $names[$checkout->actor_id] ?? __('projects.agents_reader_extension.unknown_agent');
            $line = self::lineOf($checkout, in_array($checkout->actor_id, $writerIds, true));

            $action = PageActionData::dialog(
                __('projects.checkout_changes_dialog.review'),
                DialogReferenceData::forRecord(CheckoutChangesDialog::class, $checkout->id),
            );

            $lines[] = ReaderLineData::withLineAndAction($name, $line, $action);
        }

        return $lines;
    }

    /**
     * One line per agent that works in the linked folder, on the machine of its user.
     *
     * @param  Project  $project
     * @return list<ReaderLineData>
     */
    private function folderAgentLinesOf(Project $project): array
    {
        $names = $this->names->namesOf($project->folderAgentActorIds());
        $place = __('projects.choices.local_start_label');

        return array_map(
            static fn (string $name): ReaderLineData => ReaderLineData::withLineUnder($name, $place),
            array_values($names),
        );
    }

    /**
     * Where the agent works, on which branch, and whether it writes now; a checkout that is not ready says so instead.
     */
    private static function lineOf(ProjectCheckout $checkout, bool $isWriting): string
    {
        $labels = [$checkout->mode->label()];
        $state = self::stateOf($checkout, $isWriting);

        foreach ($checkout->branch as $branch) {
            $labels[] = $branch;
        }

        return __('projects.agents_reader_extension.line', [
            'place' => implode(' ', $labels),
            'state' => $state,
        ]);
    }

    /**
     * Writing now or Not writing for a ready checkout, else its status.
     */
    private static function stateOf(ProjectCheckout $checkout, bool $isWriting): string
    {
        if ($checkout->status->isNot(ProjectCheckoutStatus::Ready)) {
            return $checkout->status->label();
        }

        if ($isWriting) {
            return __('projects.agents_reader_extension.writing');
        }

        return __('projects.agents_reader_extension.not_writing');
    }

    /**
     * The actor the checkout belongs to.
     */
    private static function actorIdOf(ProjectCheckout $checkout): string
    {
        return $checkout->actor_id;
    }
}
