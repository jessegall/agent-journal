<?php

declare(strict_types=1);

namespace App\Http\Pages\Profiles\Script\Resolvers;

use App\Http\Pages\Profiles\Script\ProfileLanguage;
use App\Http\Pages\Resolver;
use App\Http\Requests\Scripts\ProfileScriptRequest;
use App\Processes\Readers\ProfileDraftReader;
use App\Profiles\Data\ProfileScriptData;

/**
 * The script of the profile the page names, read after the page first shows: its draft and the language the editor
 * highlights, completes and checks.
 *
 * @extends Resolver<ProfileScriptData>
 */
final class ProfileScriptResolver extends Resolver
{
    public function __construct(
        private readonly ProfileDraftReader $drafts,
        private readonly ProfileLanguage $language,
        private readonly ProfileScriptRequest $request,
    ) {}

    public function resolve(): ProfileScriptData
    {
        return ProfileScriptData::build()
            ->draft($this->drafts->draft($this->request->profileKey()))
            ->language($this->language->language())
            ->finish();
    }
}
