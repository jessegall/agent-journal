<?php

declare(strict_types=1);

namespace App\Http\View\Scripts;

use App\Processes\Readers\ProfileDraftReader;
use App\Profiles\Data\ProfileKey;
use App\Profiles\Data\ProfileScriptData;
use App\Sessions\Contracts\ProfileLanguage;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The script page of one profile: its draft and the language the editor highlights, completes and checks.
 */
#[TypeScript]
final class ProfileScriptPage extends Data
{
    public readonly Lazy|ProfileScriptData $script;

    public function __construct(
        // ----------[ Dependencies ]----------

        #[Hidden, FromContainer(ProfileDraftReader::class)]
        public readonly ProfileDraftReader $drafts,
        #[Hidden, FromContainer(ProfileLanguage::class)]
        public readonly ProfileLanguage $language,

        // ----------[ Input ]----------

        public readonly string $profile,
    ) {
        $this->script = Lazy::closure(fn () => $this->resolveScript());
    }

    // ----------[ Resolvers ]----------

    private function resolveScript(): ProfileScriptData
    {
        return ProfileScriptData::build()
            ->draft($this->drafts->draft(ProfileKey::fromString($this->profile)))
            ->language($this->language->language())
            ->finish();
    }
}
