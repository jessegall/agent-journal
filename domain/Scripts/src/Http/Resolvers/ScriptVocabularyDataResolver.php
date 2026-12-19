<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Scripts\Data\ScriptVocabularyData;
use Domain\Scripts\Language\ScriptRegistry;
use Override;

/**
 * The script language's words, for the editor beside a script.
 *
 * @implements PageResolver<ScriptVocabularyData>
 */
final readonly class ScriptVocabularyDataResolver implements PageResolver
{
    public function __construct(private ScriptRegistry $registry) {}

    /**
     * The language as the parser reads it.
     */
    #[Override]
    public function resolve(): ScriptVocabularyData
    {
        return ScriptVocabularyData::ofLanguage($this->registry);
    }
}
