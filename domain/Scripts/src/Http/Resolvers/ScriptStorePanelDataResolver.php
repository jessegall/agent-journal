<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Resolvers;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Scripts\Commands\DeleteScriptStoreValue\DeleteScriptStoreValueCommand;
use Domain\Scripts\Commands\DeleteScriptStoreValues\DeleteScriptStoreValuesCommand;
use Domain\Scripts\Data\CompiledScriptData;
use Domain\Scripts\Data\ScriptStoreItemData;
use Domain\Scripts\Data\ScriptStorePanelData;
use Domain\Scripts\Http\Requests\ScriptRequest;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Models\ScriptRevision;
use Domain\Scripts\Models\ScriptStoreValue;
use Domain\Scripts\Nodes\StoreNode;
use Override;

/**
 * The values a script keeps, for its Store panel: its own for every actor, then the shared ones it names.
 *
 * @implements PageResolver<ScriptStorePanelData>
 */
final readonly class ScriptStorePanelDataResolver implements PageResolver
{
    public function __construct(private ScriptRequest $request, private ActorNameReader $names) {}

    /**
     * The Store panel's content.
     */
    #[Override]
    public function resolve(): ScriptStorePanelData
    {
        $script = $this->request->record();

        return ScriptStorePanelData::from([
            'title' => __('scripts.store_panel.title'),
            'emptyLine' => __('scripts.store_panel.empty_line'),
            'clear' => $this->clearActionOf($script),
            'items' => $this->itemsOf($script),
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
            [
                'notice' => $notice,
            ],
        );

        return $clear->withConfirm(__('scripts.store_panel.clear_question'))->asDangerous()->reading(['store']);
    }

    /**
     * The values of the script for every actor, then the shared values it names.
     *
     * @param  Script  $script
     * @return list<ScriptStoreItemData>
     */
    private function itemsOf(Script $script): array
    {
        $scriptValues = $script->allStoreValues()->all();
        $actorIds = array_merge(...array_map(self::actorIdsOf(...), $scriptValues));
        $actorNames = $this->names->namesOf($actorIds);

        $scriptItems = array_map(
            $this->itemOf(?, $actorNames),
            $scriptValues,
        );

        return [
            ...$scriptItems,
            ...$this->sharedItemsOf($script),
        ];
    }

    /**
     * A value of the script as the panel shows it.
     *
     * @param  ScriptStoreValue  $value
     * @param  array<string, string>  $actorNames
     * @return ScriptStoreItemData
     */
    private function itemOf(ScriptStoreValue $value, array $actorNames): ScriptStoreItemData
    {
        $actorName = $value->actor_id->flatMap(Option::fromArraysValue($actorNames, ?));
        $whose = $actorName->getOrCall(static fn (): string => __('scripts.store_panel.whose_script'));

        return ScriptStoreItemData::ofValue($value, $whose);
    }

    /**
     * The id of the actor the value is kept for, as a list of none or one.
     *
     * @param  ScriptStoreValue  $value
     * @return list<string>
     */
    private static function actorIdsOf(ScriptStoreValue $value): array
    {
        return [
            ...$value->actor_id,
        ];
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
        $scriptNamesByStore = $this->scriptNamesByStore();
        $items = [];

        foreach ($storeNames as $storeName) {
            foreach (Option::fromValue($values->get($storeName)) as $found) {
                $items[] = $this->sharedItemOf($found, $scriptNamesByStore[$storeName]);
            }
        }

        return $items;
    }

    /**
     * The names of the scripts that declare each shared store, read from the newest version of every script at once.
     *
     * @return array<string, list<string>>
     */
    private function scriptNamesByStore(): array
    {
        $scripts = Script::query()->get()->load('newestRevision');
        $namesByStore = [];

        foreach ($scripts as $saved) {
            foreach ($this->sharedStoreNamesOf($saved) as $storeName) {
                $namesByStore[$storeName][] = $saved->name;
            }
        }

        return $namesByStore;
    }

    /**
     * The shared stores the loaded newest version of the script declares.
     *
     * @param  Script  $script
     * @return list<string>
     */
    private function sharedStoreNamesOf(Script $script): array
    {
        $newest = Option::fromValue($script->newestRevision);
        $compiled = $newest->flatMap(static fn (ScriptRevision $revision): Option => $revision->compiled);
        $stores = $compiled->map(static fn (CompiledScriptData $found): array => $found->stores)->getOrElse([]);
        $shared = array_filter($stores, static fn (StoreNode $store): bool => $store->isShared());

        return array_values(array_map(static fn (StoreNode $store): string => $store->name, $shared));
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
            [
                'notice' => __('scripts.store_panel.shared_cleared'),
            ],
        );

        $action = $clear->withConfirm($question)->asDangerous()->reading(['store']);

        return ScriptStoreItemData::ofSharedValue($value, __('scripts.store_panel.whose_shared'), $action);
    }
}
