<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Core\Agents\Http\Requests\AgentRequest;
use Domain\Scripts\Data\ScriptStoreItemData;
use Domain\Scripts\Data\ScriptStorePanelData;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Models\ScriptStoreValue;
use Override;
use PhpOption\Option;

/**
 * What scripts keep for one agent, for the Store panel of the agent, each with the script behind it.
 *
 * @implements PageResolver<ScriptStorePanelData>
 */
final readonly class AgentStorePanelDataResolver implements PageResolver
{
    public function __construct(private AgentRequest $request) {}

    /**
     * The Store panel's content.
     */
    #[Override]
    public function resolve(): ScriptStorePanelData
    {
        $agent = $this->request->record();
        $values = ScriptStoreValue::query()->keptForActor($agent->actor_id)->get()->all();
        $scriptIdColumn = array_column($values, 'script_id');
        $scriptIds = array_unique($scriptIdColumn);
        $scripts = Script::query()->findMany($scriptIds);
        $scriptNames = $scripts->pluck('name', 'id')->all();

        $items = array_map(
            static fn (ScriptStoreValue $value): ScriptStoreItemData => self::itemOf($value, $scriptNames),
            $values,
        );

        return ScriptStorePanelData::from([
            'title' => __('scripts.agent_store_panel.title'),
            'emptyLine' => __('scripts.agent_store_panel.empty_line'),
            'clearQuestion' => __('scripts.agent_store_panel.clear_question', ['agent' => $agent->name]),
            'items' => $items,
            'clearHref' => route('agents.store.clear', ['agent' => $agent->id]),
        ]);
    }

    /**
     * A value kept for the agent, with the name of the script behind it.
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
