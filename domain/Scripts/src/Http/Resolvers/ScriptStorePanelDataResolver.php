<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Resolvers;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Support\ViewerTimeZone;
use Domain\Scripts\Commands\DeleteScriptStoreValue\DeleteScriptStoreValueCommand;
use Domain\Scripts\Commands\DeleteScriptStoreValues\DeleteScriptStoreValuesCommand;
use Domain\Scripts\Data\ScriptStoreItemData;
use Domain\Scripts\Data\ScriptStorePanelData;
use Domain\Scripts\Http\Requests\ScriptRequest;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Models\ScriptStoreValue;
use Domain\Scripts\Nodes\StoreNode;
use Override;

/**
 * The values a script keeps, for its Store panel: its own for every actor, then the shared ones it names.
 *
 * @implements PageResolver<ScriptStorePanelData>
 */
#[ReadsWholeTable('a panel somebody opened, over the versions of few scripts', ['script_revisions'])]
final readonly class ScriptStorePanelDataResolver implements PageResolver
{
    public function __construct(
        private ScriptRequest $request,
        private ActorNameReader $names,
        private CurrentActor $current,
        private ViewerTimeZone $zone,
    ) {}

    /**
     * The Store panel's content.
     */
    #[Override]
    public function resolve(): ScriptStorePanelData
    {
        $script = $this->request->record();
        $values = $script->newestStoreValuesFor($this->current->actor());
        $count = $script->storeValueCountFor($this->current->actor());

        return ScriptStorePanelData::from([
            'title' => __('scripts.store_panel.title'),
            'emptyLine' => __('scripts.store_panel.empty_line'),
            'moreLine' => ScriptStorePanelData::moreLineOf($count - $values->count()),
            'clear' => $this->clearActionOf($script),
            'items' => [...$this->itemsOf($values->values()->all()), ...$this->sharedItemsOf($script)],
        ]);
    }

    /**
     * Clear store, which confirms first and reads only the store again.
     */
    private function clearActionOf(Script $script): PageActionData
    {
        $notice = __('scripts.store_panel.cleared');

        $clear = PageActionData::ofCommand(
            __('scripts.store_panel.clear_label'),
            DeleteScriptStoreValuesCommand::class,
            $script->id,
            ['notice' => $notice],
        );

        return $clear->withConfirm(__('scripts.store_panel.clear_question'))->asDangerous()->reading(['store']);
    }

    /**
     * The values of the script, each with the actor it is kept for.
     *
     * @param  list<ScriptStoreValue>  $values
     * @return list<ScriptStoreItemData>
     */
    private function itemsOf(array $values): array
    {
        $actorIds = array_merge(...array_map(self::actorIdsOf(...), $values));
        $actorNames = $this->names->namesOf($actorIds);

        $forAll = __('scripts.store_panel.owner_script');
        $items = [];

        foreach ($values as $value) {
            $owner = $value->actor_id->flatMap(Option::fromArraysValue($actorNames, ?))->getOrElse($forAll);

            $items[] = ScriptStoreItemData::ofValue($value, $owner, $this->zone);
        }

        return $items;
    }

    /**
     * The id of the actor the value is kept for, as a list of none or one.
     *
     * @param  ScriptStoreValue  $value
     * @return list<string>
     */
    private static function actorIdsOf(ScriptStoreValue $value): array
    {
        return [...$value->actor_id];
    }

    /**
     * The shared values the script names, each with its own Clear that names the scripts that use it.
     *
     * @param  Script  $script
     * @return list<ScriptStoreItemData>
     */
    private function sharedItemsOf(Script $script): array
    {
        $storeNames = array_map(static fn (StoreNode $store): string => $store->name, $script->sharedStores());

        if ($storeNames === []) {
            return [];
        }

        $values = ScriptStoreValue::query()->sharedNamed($storeNames)->get()->keyBy('name');
        $scriptNamesByStore = $this->scriptNamesByStore($storeNames);
        $items = [];

        foreach ($storeNames as $storeName) {
            foreach (Option::fromValue($values->get($storeName)) as $found) {
                $items[] = $this->sharedItemOf($found, $scriptNamesByStore[$storeName]);
            }
        }

        return $items;
    }

    /**
     * The names of the scripts that declare each shared store, read only of those that name one of these.
     *
     * @param  list<string>  $storeNames
     * @return array<string, list<string>>
     */
    private function scriptNamesByStore(array $storeNames): array
    {
        $scripts = Script::query()->namingStores($storeNames)->with(['newestRevision', 'approvedRevision'])->inPartsById();
        $namesByStore = [];

        foreach ($scripts as $saved) {
            foreach ($saved->sharedStores() as $store) {
                $namesByStore[$store->name][] = $saved->name;
            }
        }

        return $namesByStore;
    }

    /**
     * A shared value as the panel shows it, with its own Clear.
     *
     * @param  ScriptStoreValue  $value
     * @param  list<string>  $scriptNames
     * @return ScriptStoreItemData
     */
    private function sharedItemOf(ScriptStoreValue $value, array $scriptNames): ScriptStoreItemData
    {
        $question = __('scripts.store_panel.clear_shared_question', [
            'name' => $value->name,
            'scripts' => implode(', ', $scriptNames),
        ]);

        $clear = PageActionData::ofCommand(
            __('scripts.store_panel.clear_shared_label'),
            DeleteScriptStoreValueCommand::class,
            $value->id,
            ['notice' => __('scripts.store_panel.shared_cleared')],
        );

        $action = $clear->withConfirm($question)->asDangerous()->reading(['store']);

        $owner = __('scripts.store_panel.owner_shared');

        return ScriptStoreItemData::ofSharedValue($value, $owner, $action, $this->zone);
    }
}
