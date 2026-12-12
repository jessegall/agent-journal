<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Layouts;

use App\Http\Attributes\DataResolver;
use App\Http\Attributes\RecordReader;
use App\Http\ChildPages\ChildPageRegistry;
use App\Http\ChildPages\Contracts\ChildPage;
use App\Http\Data\PageComponentData;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\HasRecordReader;
use Domain\Scripts\Data\ScriptCompilationData;
use Domain\Scripts\Data\ScriptPanelData;
use Domain\Scripts\Data\ScriptPanelSetData;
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
     * The panels beside the editor, and the one this page opens.
     */
    #[Computed]
    public ClosureLazy|ScriptPanelSetData $panels {
        get => Lazy::closure($this->panelSet(...));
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
     * Every panel a domain registered for a script, with this page's own as the open one.
     */
    private function panelSet(): ScriptPanelSetData
    {
        $scriptId = $this->request->recordId();
        $panels = [];

        foreach ($this->childPages->childrenOf(self::class) as $page) {
            $panels[] = ScriptPanelData::ofPage($page, $scriptId);
        }

        return ScriptPanelSetData::from([
            'openKey' => static::key(),
            'component' => static::panelComponent(),
            'panels' => $panels,
        ]);
    }
}
