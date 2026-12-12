<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Layouts;

use App\Http\Attributes\DataResolver;
use App\Http\Attributes\RecordReader;
use App\Http\ChildPages\ChildPageRegistry;
use App\Http\ChildPages\Contracts\ChildPage;
use App\Http\ChildPages\Data\PagePanelData;
use App\Http\Data\PageComponentData;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\HasRecordReader;
use Domain\Scripts\Data\ScriptCompilationData;
use Domain\Scripts\Data\ScriptVocabularyData;
use Domain\Scripts\Events\ScriptEvent;
use Domain\Scripts\Http\Requests\ScriptRequest;
use Domain\Scripts\Http\Resolvers\ScriptCompilationDataResolver;
use Domain\Scripts\Http\Resolvers\ScriptResourceResolver;
use Domain\Scripts\Http\Resolvers\ScriptRevisionNumberResolver;
use Domain\Scripts\Http\Resolvers\ScriptVocabularyDataResolver;
use Domain\Scripts\Resources\ScriptResource;
use Inertia\LiveProp;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * The page object of a script in its editor with one panel open beside it. Each panel is a child page of its own, which
 * any domain may add.
 */
abstract class ScriptPanelPageLayout extends ScriptsPageLayout implements ChildPage
{
    use HasRecordReader;

    #[Hidden, FromContainer(ScriptRequest::class)]
    public ScriptRequest $request;

    #[Hidden, FromContainer(ChildPageRegistry::class)]
    public ChildPageRegistry $childPages;

    #[RecordReader(ScriptRequest::class)]
    public ClosureLazy|RecordReaderData $reader;

    #[DataResolver(ScriptVocabularyDataResolver::class)]
    public ClosureLazy|ScriptVocabularyData $vocabulary;

    #[DataResolver(ScriptResourceResolver::class, invalidatedBy: [ScriptEvent::class])]
    public LiveProp|ScriptResource $script;

    #[DataResolver(ScriptCompilationDataResolver::class, invalidatedBy: [ScriptEvent::class])]
    public LiveProp|ScriptCompilationData $compilation;

    #[DataResolver(ScriptRevisionNumberResolver::class)]
    public ClosureLazy|int $revisionNumber;

    /**
     * The panel beside the editor, with this page open.
     */
    #[Computed]
    public ClosureLazy|PagePanelData $panel {
        get => Lazy::closure($this->panelOf(...));
    }

    /**
     * The component that draws the panel.
     */
    abstract public static function panelComponent(): PageComponentData;

    /**
     * The editor takes the whole page.
     */
    final protected function isListHidden(): bool
    {
        return true;
    }

    /**
     * The script's own reader, which edits its source.
     *
     * @return Option<PageComponentData>
     */
    final protected function slotComponent(): Option
    {
        return new Some(PageComponentData::ofPage(self::class, 'components/reader/ScriptReader'));
    }

    /**
     * The panel beside the editor: every child page a domain registered for a script, with this page open.
     */
    private function panelOf(): PagePanelData
    {
        return PagePanelData::from([
            'label' => 'Beside the script',
            'tabs' => $this->childPages->tabsOf(self::class, ['script' => $this->request->recordId()]),
            'openKey' => static::key(),
            'component' => static::panelComponent(),
        ]);
    }
}
