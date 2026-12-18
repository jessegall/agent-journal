<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Resolvers;

use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Scripts\Data\ScriptStoreItemData;
use Domain\Scripts\Data\ScriptStorePanelData;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Models\ScriptStoreValue;
use Override;

/**
 * What scripts keep for one actor, for its Store panel, each value with the script behind it.
 *
 * @implements PageResolver<ScriptStorePanelData>
 */
abstract readonly class ActorStorePanelDataResolver implements PageResolver
{
    /**
     * The Store panel's content.
     */
    #[Override]
    final public function resolve(): ScriptStorePanelData
    {
        $values = ScriptStoreValue::query()->keptForActor($this->actorId())->get()->all();
        $scriptIdColumn = array_column($values, 'script_id');
        $scriptIds = array_unique($scriptIdColumn);
        $scripts = Script::query()->findMany($scriptIds);
        $scriptNames = $scripts->pluck('name', 'id')->all();

        $items = array_map(
            static fn (ScriptStoreValue $value): ScriptStoreItemData => self::itemOf($value, $scriptNames),
            $values,
        );

        return ScriptStorePanelData::from([
            'title' => $this->title(),
            'emptyLine' => $this->emptyLine(),
            'clear' => $this->clearAction(),
            'items' => array_values($items),
        ]);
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
     * A value kept for the actor, with the name of the script behind it.
     *
     * @param  ScriptStoreValue  $value
     * @param  array<string, string>  $scriptNames
     * @return ScriptStoreItemData
     */
    private static function itemOf(ScriptStoreValue $value, array $scriptNames): ScriptStoreItemData
    {
        $scriptName = Option::fromValue($scriptNames[$value->script_id] ?? null);

        return ScriptStoreItemData::ofValue($value, $scriptName->getOrCall(static fn (): string => __('scripts.agent_store_panel.deleted_script')));
    }
}
