<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use App\Engine\Scripting\ScriptBindingRegistry;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Profiles\Http\Requests\ProfileRequest;
use Domain\Profiles\ProfilesApi;
use Domain\Profiles\ProfilesDomain;
use Domain\Scripts\Data\ProfileScriptsPanelData;
use Domain\Scripts\Models\Script;
use Override;

/**
 * The scripts that belong to the profile, and whether the viewer may make one.
 *
 * @implements PageResolver<ProfileScriptsPanelData>
 */
#[RequiresOptionalDomain(ProfilesDomain::class)]
final readonly class ProfileScriptsPanelDataResolver implements PageResolver
{
    public function __construct(
        private ProfileRequest $request,
        private ProfilesApi $profiles,
        private CurrentActor $current,
        private ScriptBindingRegistry $bindings,
    ) {}

    /**
     * The Scripts panel's content.
     */
    #[Override]
    public function resolve(): ProfileScriptsPanelData
    {
        $profile = $this->profiles->findOrFail($this->request->recordId());
        $record = RecordReference::of($profile);
        $bound = Script::query()->boundTo($record)->newestFirst()->get()->values()->all();
        $scripts = array_map(self::itemOf(...), $bound);

        return ProfileScriptsPanelData::from([
            'title' => __('scripts.profile_scripts.panel.title'),
            'emptyLine' => __('scripts.profile_scripts.panel.empty_line'),
            'items' => $scripts,
            'canCreate' => $this->bindings->canEdit($this->current->actor(), $record),
            'createHref' => route('scripts.create'),
            'binding' => "{$record->type}:{$record->id}",
            'nameLabel' => __('scripts.profile_scripts.panel.name_label'),
            'sourceLabel' => __('scripts.profile_scripts.panel.source_label'),
            'createLabel' => __('scripts.profile_scripts.panel.create_label'),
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
