<?php

declare(strict_types=1);

namespace Domain\Plans\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ForRecord;
use App\Http\Data\ReaderStateData;
use App\Http\Support\PanelListEntry;
use Domain\Chat\ChatDomain;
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
final readonly class PlanPanelItemSource implements PanelItemSource
{
    public function __construct(private PlanProgressReader $progress) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function entriesOf(array $recordIds): array
    {
        $plans = Plan::query()->forPanelList()->findMany($recordIds)->values()->all();

        $this->progress->count($plans);

        return array_map(self::entryOf(...), $plans);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function itemsOf(array $recordIds): array
    {
        $plans = array_values(Plan::query()->latest('updated_at')->findMany($recordIds)->all());

        $this->progress->count($plans);

        return array_values(PlanPanelItemData::collect($plans));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function readerStateOf(string $recordId): Option
    {
        $plan = Option::fromValue(Plan::query()->find($recordId));

        return $plan->map(self::stateOf(...));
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

        $group = PlanPanelItemData::groupOf($plan->status);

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
