<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Pages\Profiles\Script\Resolvers;

use App\Http\Pages\PageDataResolver;
use Domain\Profiles\Data\ProfileScriptData;
use Domain\Profiles\Http\Profiles\Script\ProfileLanguage;
use Domain\Profiles\Http\Requests\Scripts\ProfileScriptRequest;
use Domain\Profiles\Processes\Readers\ProfileDraftReader;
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
        private readonly ProfileDraftReader $drafts,
        private readonly ProfileLanguage $language,
        private readonly ProfileScriptRequest $request,
    ) {}

    protected function resolveValue(): ProfileScriptData
    {
        return ProfileScriptData::from([
            'draft' => $this->drafts->draft($this->request->profileKey()),
            'language' => $this->language->language(),
        ]);
    }
}
