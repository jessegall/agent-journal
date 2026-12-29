<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Resolvers;

use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageActionData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Support\ViewerTimeZone;
use Domain\Scripts\Data\ScriptStoreItemData;
use Domain\Scripts\Data\ScriptStorePanelData;
use Domain\Scripts\Events\ScriptEvent;
use Domain\Scripts\Events\ScriptStoreValueEvent;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Models\ScriptStoreValue;
use Override;

/**
 * What scripts keep for one actor, for its Store panel, each value with the script behind it.
 *
 * @implements PageResolver<ScriptStorePanelData>
 */
#[ReadsWholeTable('a panel somebody opened', ['script_store_values'])]
abstract readonly class ActorStorePanelDataResolver implements PageResolver
{
    public function __construct(private ViewerTimeZone $zone) {}

    /**
     * The Store panel's content.
     */
    #[Override]
    final public function resolve(): ScriptStorePanelData
    {
        $kept = ScriptStoreValue::query()->keptForActor($this->actorId());
        $count = $kept->count();
        $values = $kept->lastChanged(Script::SHOWN_STORE_VALUES)->get()->values()->all();

        return ScriptStorePanelData::from([
            'title' => $this->title(),
            'emptyLine' => $this->emptyLine(),
            'moreLine' => ScriptStorePanelData::moreLineOf($count - count($values)),
            'clear' => $this->clearAction(),
            'items' => $this->itemsOf($values),
        ]);
    }

    /**
     * The broadcasts that change values on the panel: only scripts whose names appear and this actor's values.
     *
     * @return list<string>
     */
    final public function reloadEvents(): array
    {
        $scriptIds = ScriptStoreValue::query()
            ->keptForActor($this->actorId())
            ->lastChanged(Script::SHOWN_STORE_VALUES)
            ->toBase()
            ->pluck('script_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $scripts = array_map(RecordReference::to(Script::class, ?), $scriptIds);
        $actor = RecordReference::toActor($this->actorId());

        return [
            ...DataResolver::broadcastNamesAt([ScriptEvent::class], $scripts),
            ...DataResolver::broadcastNamesAt([ScriptStoreValueEvent::class], [$actor]),
        ];
    }

    /**
     * Each value with the name of the script that keeps it.
     *
     * @param  list<ScriptStoreValue>  $values
     * @return list<ScriptStoreItemData>
     */
    private function itemsOf(array $values): array
    {
        $scriptIds = array_merge(...array_map(self::scriptIdsOf(...), $values));
        $scripts = Script::query()->findMany(array_unique($scriptIds));
        $scriptNames = $scripts->pluck('name', 'id')->all();
        $deleted = __('scripts.agent_store_panel.deleted_script');

        $items = [];

        foreach ($values as $value) {
            $owner = $value->script_id->flatMap(Option::fromArraysValue($scriptNames, ?))->getOrElse($deleted);

            $items[] = ScriptStoreItemData::ofValue($value, $owner, $this->zone);
        }

        return $items;
    }

    /**
     * Clear store, which confirms first and reads only the store again.
     */
    private function clearAction(): PageActionData
    {
        $clear = PageActionData::post(__('scripts.store_panel.clear_label'), $this->clearHref());

        return $clear->withConfirm($this->clearQuestion())->asDangerous()->reading(['store']);
    }

    /**
     * The actor whose values the panel shows.
     */
    abstract protected function actorId(): string;

    /**
     * The panel's title.
     */
    abstract protected function title(): string;

    /**
     * What the panel says while nothing is kept.
     */
    abstract protected function emptyLine(): string;

    /**
     * The question Clear store shows first.
     */
    abstract protected function clearQuestion(): string;

    /**
     * The address that clears what the panel shows.
     */
    abstract protected function clearHref(): string;

    /**
     * The id of the script the value is kept for, as a list of none or one.
     *
     * @param  ScriptStoreValue  $value
     * @return list<string>
     */
    private static function scriptIdsOf(ScriptStoreValue $value): array
    {
        return [...$value->script_id];
    }
}
