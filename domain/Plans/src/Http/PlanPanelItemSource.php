<?php

declare(strict_types=1);

namespace Domain\Plans\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ForRecord;
use App\Http\Data\ReaderStateData;
use App\Http\Support\PanelListEntry;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatAwareItemSource;
use Domain\Chat\Contracts\PanelItemSource;
use Domain\Plans\Data\PlanPanelItemData;
use Domain\Plans\Models\Plan;
use Domain\Plans\Support\PlanProgressReader;
use Override;

/**
 * The plans of a chat as the items of its Plans tab, each with how many of its tasks are done.
 */
#[ForRecord(Plan::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class PlanPanelItemSource implements ChatAwareItemSource
{
    /**
     * The chat for this list, when opened in a chat.
     *
     * @var Option<string>
     */
    private Option $inboxId;

    public function __construct(private PlanProgressReader $progress, private ChatPlanSource $plans)
    {
        $this->inboxId = new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function inChat(string $inboxId): PanelItemSource
    {
        return clone ($this, ['inboxId' => new Some($inboxId)]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function changeEventsIn(string $inboxId): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function entriesOf(array $recordIds): array
    {
        $plans = $this->plansOf($recordIds);

        $this->progress->count($plans);

        return array_map(self::entryOf(...), $plans);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function itemsOf(array $recordIds): array
    {
        $plans = $this->plansOf($recordIds);

        $this->progress->count($plans);

        return array_values(PlanPanelItemData::collect($plans));
    }

    /**
     * The plans for these rows, in the order the plans stand in the list.
     *
     * @param  list<string>  $recordIds
     * @return list<Plan>
     */
    private function plansOf(array $recordIds): array
    {
        foreach ($this->inboxId as $inboxId) {
            return $this->plans->plansIn($inboxId)->only($recordIds)->values()->all();
        }

        return Plan::query()->forPanelList()->findMany($recordIds)->values()->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function readerStateOf(string $recordId): Option
    {
        return Plan::findById($recordId)->map(self::stateOf(...));
    }

    /**
     * Where the plan stands, by its columns and how many of its tasks are done.
     */
    private static function entryOf(Plan $plan): PanelListEntry
    {
        $facts = [
            ...$plan->getAttributes(),
            'progress' => $plan->progressLine(),
        ];

        $group = $plan->status->group();

        return new PanelListEntry($plan->id, $facts, new Some($group));
    }

    /**
     * The status of the plan, in its tone.
     */
    private static function stateOf(Plan $plan): ReaderStateData
    {
        return ReaderStateData::of($plan->status->label(), $plan->status->tone());
    }
}
