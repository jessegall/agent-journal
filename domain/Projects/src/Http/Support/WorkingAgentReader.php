<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Options\Some;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderStateData;
use App\Http\Enums\StateTone;
use Domain\Projects\Dto\WorkingAgent;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Http\Dialogs\CheckoutChangesDialog;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Models\StorageLock;

/**
 * Reads which agents work in a project, each with its folder, its branch and whether it edits files now.
 */
final readonly class WorkingAgentReader
{
    public function __construct(private ActorNameReader $names) {}

    /**
     * The agents with a folder of the project on this server, then those that work in the linked folder.
     *
     * @param  Project  $project
     * @return list<WorkingAgent>
     */
    public function agentsOf(Project $project): array
    {
        $checkouts = array_values($project->allWorkingCheckouts()->all());
        $folderAgentIds = $project->folderAgentActorIds();
        $names = $this->names->namesOf([...array_map(self::actorIdOf(...), $checkouts), ...$folderAgentIds]);
        $writerIds = StorageLock::queryUnder(Project::query()->whereKey($project->id))->pluck('actor_id')->all();
        $unknown = __('projects.agents_reader_extension.unknown_agent');
        $agents = [];

        foreach ($checkouts as $checkout) {
            $isWriting = in_array($checkout->actor_id, $writerIds, true);

            $agents[] = self::agentIn($checkout, $names[$checkout->actor_id] ?? $unknown, $isWriting);
        }

        foreach ($folderAgentIds as $actorId) {
            $name = $names[$actorId] ?? $unknown;

            $agents[] = new WorkingAgent($actorId, $name, __('projects.choices.local_start_label'));
        }

        return $agents;
    }

    /**
     * The agent of the checkout, with its folder, its branch and Review for the files it changed.
     */
    private static function agentIn(ProjectCheckout $checkout, string $name, bool $isWriting): WorkingAgent
    {
        $review = PageActionData::dialog(
            __('projects.checkout_changes_dialog.review'),
            DialogReferenceData::forRecord(CheckoutChangesDialog::class, $checkout->id),
        );

        $state = self::stateOf($checkout, $isWriting);

        return new WorkingAgent(
            $checkout->actor_id,
            $name,
            self::placeOf($checkout),
            $isWriting,
            new Some($state),
            new Some($review),
        );
    }

    /**
     * What the folder of the checkout is, with its branch when it has one of its own.
     */
    private static function placeOf(ProjectCheckout $checkout): string
    {
        foreach ($checkout->branch as $branch) {
            return "{$checkout->mode->label()} {$branch}";
        }

        return $checkout->mode->label();
    }

    /**
     * Whether a ready checkout is written in now, else its status.
     */
    private static function stateOf(ProjectCheckout $checkout, bool $isWriting): ReaderStateData
    {
        if ($checkout->status->is(ProjectCheckoutStatus::Failed)) {
            return ReaderStateData::of($checkout->status->label(), StateTone::Danger);
        }

        if ($checkout->status->isNot(ProjectCheckoutStatus::Ready)) {
            return ReaderStateData::of($checkout->status->label(), StateTone::Busy);
        }

        if ($isWriting) {
            return ReaderStateData::of(__('projects.agents_reader_extension.writing'), StateTone::Busy);
        }

        return ReaderStateData::of(__('projects.agents_reader_extension.not_writing'), StateTone::Quiet);
    }

    /**
     * The actor the checkout belongs to.
     */
    private static function actorIdOf(ProjectCheckout $checkout): string
    {
        return $checkout->actor_id;
    }
}
