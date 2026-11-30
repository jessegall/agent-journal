<?php

declare(strict_types=1);

namespace App\Http\Pages\Scripts;

use App\Web\Creation\SurfaceContext;

use App\Http\Pages\Scripts\Show as ProfileScriptPageData;
use App\Http\Pages\Scripts\ProfileScriptsShow;
use App\Processes\Readers\ProfileDraftReader;
use App\Profiles\Data\ProfileScriptData;
use App\Sessions\Contracts\ProfileLanguage;
use App\Values\ProfileKey;
use App\Web\Creation\Contracts\ContextPageBuilder;

/**
 * Reads a profile's shared script draft and the language for the owner's script editor.
 */
final readonly class ShowBuilder implements ContextPageBuilder
{
    public function __construct(
        private ProfileDraftReader $drafts,
        private ProfileLanguage $language,
        private ProfileScriptsShow $layout,
    ) {}

    public function build(SurfaceContext $context): ProfileScriptPageData
    {
        $visit = $context->visit();

        $profile = ProfileKey::from((string) $visit->route('profile'));

        $script = ProfileScriptData::build()
            ->draft($this->drafts->draft($profile))
            ->language($this->language->language())
            ->finish();

        return ProfileScriptPageData::build()->shown($this->layout->of($script))->finish();
    }
}
