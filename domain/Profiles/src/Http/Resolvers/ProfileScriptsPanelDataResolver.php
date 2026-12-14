<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Profiles\Data\ProfileScriptsPanelData;
use Domain\Profiles\Http\Requests\ProfileRequest;
use Domain\Scripts\Models\Script;
use Domain\Scripts\ScriptsApi;
use Domain\Scripts\ScriptsDomain;
use Override;

/**
 * The scripts that belong to the profile, asked of Scripts, and whether the viewer may make one.
 *
 * @implements PageResolver<ProfileScriptsPanelData>
 */
#[RequiresOptionalDomain(ScriptsDomain::class)]
final readonly class ProfileScriptsPanelDataResolver implements PageResolver
{
    public function __construct(private ProfileRequest $request, private ScriptsApi $scripts, private CurrentActor $current) {}

    /**
     * The Scripts panel's content.
     */
    #[Override]
    public function resolve(): ProfileScriptsPanelData
    {
        $profile = $this->request->record();
        $record = RecordReference::of($profile);
        $scripts = array_map(self::itemOf(...), $this->scripts->scriptsOf($record));

        return ProfileScriptsPanelData::from([
            'title' => __('profiles.scripts_panel.title'),
            'emptyLine' => __('profiles.scripts_panel.empty_line'),
            'scripts' => $scripts,
            'canCreate' => $profile->actor_id === $this->current->actor()->getKey(),
            'createHref' => route('scripts.create'),
            'binding' => "{$record->type}:{$record->id}",
            'nameLabel' => __('profiles.scripts_panel.name_label'),
            'sourceLabel' => __('profiles.scripts_panel.source_label'),
            'createLabel' => __('profiles.scripts_panel.create_label'),
        ]);
    }

    /**
     * A script of the profile as a way to its editor.
     */
    private static function itemOf(Script $script): ListPageItemData
    {
        return ListPageItemData::of($script->id, $script->name, Icon::Command, route('scripts.show', $script->id));
    }
}
