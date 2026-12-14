<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Pages;

use App\Http\Attributes\DataResolver;
use App\Http\Data\PageComponentData;
use App\Http\Screens\Attributes\Route;
use Domain\Scripts\Data\ScriptVocabularyData;
use Domain\Scripts\Http\Layouts\ScriptsPageLayout;
use Domain\Scripts\Http\Resolvers\ScriptVocabularyDataResolver;
use Override;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A new script in the editor, not yet saved: its name and its text, kept in the browser until Save creates it.
 */
#[TypeScript]
#[Route('/scripts/new', 'scripts.new')]
final class ScriptNewPage extends ScriptsPageLayout
{
    #[DataResolver(ScriptVocabularyDataResolver::class)]
    public ClosureLazy|ScriptVocabularyData $vocabulary;

    /**
     * Where Save creates the script.
     */
    #[Computed]
    public string $createHref {
        get => route('scripts.create');
    }

    /**
     * Where the typed text is checked without saving it.
     */
    #[Computed]
    public string $compileHref {
        get => route('scripts.compile');
    }

    /**
     * The editor takes the whole page.
     */
    #[Override]
    protected function isListHidden(): bool
    {
        return true;
    }

    /**
     * The editor of a new script.
     *
     * @return Option<PageComponentData>
     */
    #[Override]
    protected function slotComponent(): Option
    {
        return self::relativeComponent('components/reader/NewScriptEditor');
    }
}
