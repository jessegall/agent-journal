<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Pages\Profiles\Script\Resolvers;

use App\Http\Pages\PageDataResolver;
use Domain\Profiles\Data\ProfileScriptData;
use Domain\Profiles\Http\Profiles\Script\ProfileLanguage;
use Domain\Profiles\Http\Requests\Scripts\ProfileScriptRequest;
use Domain\Profiles\Resolvers\WorkingDraftResolver;
use Domain\Profiles\Support\ProfileDraftValidator;
use Illuminate\Container\Attributes\Scoped;

/**
 * The script of the profile the page names, read after the page first shows: its draft and the language the editor
 * highlights, completes and checks.
 *
 * @extends PageDataResolver<ProfileScriptData>
 */
#[Scoped]
final class ProfileScriptDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly ProfileDraftValidator $drafts,
        private readonly ProfileLanguage $language,
        private readonly ProfileScriptRequest $request,
    ) {}

    protected function resolveValue(): ProfileScriptData
    {
        $draft = WorkingDraftResolver::of($this->request->profileKey())->resolve();
        $source = $draft->workingSource();
        $checked = $this->drafts->checked($draft->profile_key, $draft->revision, $source, $draft->working_version);

        return ProfileScriptData::from([
            'draft' => $checked,
            'language' => $this->language->language(),
        ]);
    }
}
