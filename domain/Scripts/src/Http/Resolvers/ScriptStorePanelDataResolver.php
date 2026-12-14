<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Resolvers;

use App\Engine\Actors\ActorNameReader;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Scripts\Data\ScriptStoreItemData;
use Domain\Scripts\Data\ScriptStorePanelData;
use Domain\Scripts\Http\Requests\ScriptRequest;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Models\ScriptStoreValue;
use Override;

/**
 * The values a script keeps, for its Store panel: its own for every actor, then the shared ones it names.
 *
 * @implements PageResolver<ScriptStorePanelData>
 */
final readonly class ScriptStorePanelDataResolver implements PageResolver
{
    /**
     * How the panel writes when a value last changed.
     */
    private const string CHANGED_FORMAT = 'j M Y, H:i';

    public function __construct(private ScriptRequest $request, private ActorNameReader $names) {}

    /**
     * The Store panel's content.
     */
    #[Override]
    public function resolve(): ScriptStorePanelData
    {
        $script = $this->request->record();

        return ScriptStorePanelData::from([
            'items' => $this->itemsOf($script),
            'clearHref' => route('scripts.store.clear', ['script' => $script->id]),
        ]);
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
        $actorNames = $this->names->namesOf(array_column($scriptValues, 'actor_id'));

        $scriptItems = array_map(
            fn (ScriptStoreValue $value): ScriptStoreItemData => $this->itemOf($value, $actorNames),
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
        $whose = $actorNames[$value->actor_id] ?? __('scripts.store_panel.whose_script');

        return ScriptStoreItemData::from([
            'key' => $value->id,
            'name' => $value->name,
            'whose' => $whose,
            'value' => self::textOf($value),
            'changed' => $value->asResource()->updatedAt->format(self::CHANGED_FORMAT),
        ]);
    }

    /**
     * The shared values the script names, each with the scripts that use it.
     *
     * @param  Script  $script
     * @return list<ScriptStoreItemData>
     */
    private function sharedItemsOf(Script $script): array
    {
        $items = [];
        $scripts = Script::query()->get()->all();

        foreach ($script->sharedStores() as $store) {
            $value = ScriptStoreValue::query()->of('', '', $store->name)->option();

            foreach ($value as $found) {
                $items[] = $this->sharedItemOf($script, $found, self::scriptNamesUsing($scripts, $store->name));
            }
        }

        return $items;
    }

    /**
     * A shared value as the panel shows it, with its own Clear.
     *
     * @param  Script  $script
     * @param  ScriptStoreValue  $value
     * @param  list<string>  $scriptNames
     * @return ScriptStoreItemData
     */
    private function sharedItemOf(Script $script, ScriptStoreValue $value, array $scriptNames): ScriptStoreItemData
    {
        return ScriptStoreItemData::from([
            'key' => $value->id,
            'name' => $value->name,
            'whose' => __('scripts.store_panel.whose_shared'),
            'value' => self::textOf($value),
            'changed' => $value->asResource()->updatedAt->format(self::CHANGED_FORMAT),
            'sharedNote' => __('scripts.store_panel.shared_note', ['scripts' => implode(', ', $scriptNames)]),
            'clearHref' => route('scripts.store.clear-shared', ['script' => $script->id, 'storeValue' => $value->id]),
        ]);
    }

    /**
     * The names of the scripts that declare the shared store.
     *
     * @param  list<Script>  $scripts
     * @param  string  $storeName
     * @return list<string>
     */
    private static function scriptNamesUsing(array $scripts, string $storeName): array
    {
        $using = array_filter($scripts, static fn (Script $found): bool => $found->hasSharedStore($storeName));

        return array_values(array_map(static fn (Script $found): string => $found->name, $using));
    }

    /**
     * The value as the panel writes it.
     */
    private static function textOf(ScriptStoreValue $value): string
    {
        return (string) json_encode($value->value->value);
    }
}
