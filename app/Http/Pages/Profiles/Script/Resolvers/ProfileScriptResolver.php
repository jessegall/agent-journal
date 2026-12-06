<?php

declare(strict_types=1);

namespace App\Http\Pages\Profiles\Script\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Http\Profiles\Script\ProfileLanguage;
use App\Http\Requests\Scripts\ProfileScriptRequest;
use App\Processes\Readers\ProfileDraftReader;
use App\Profiles\Data\ProfileScriptData;
use Illuminate\Container\Attributes\Scoped;

/**
 * The script of the profile the page names, read after the page first shows: its draft and the language the editor
 * highlights, completes and checks.
 *
 * @extends PageDataResolver<ProfileScriptData>
 */
#[Scoped]
final class ProfileScriptResolver extends PageDataResolver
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
