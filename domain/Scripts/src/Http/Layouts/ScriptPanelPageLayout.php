<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Layouts;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Attributes\DataResolver;
use App\Http\Attributes\RecordReader;
use App\Http\Data\PageComponentData;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\HasRecordReader;
use App\Http\Screens\Attributes\KeptValue;
use App\Http\Screens\Attributes\ParentPage;
use App\Http\Screens\Contracts\ChildScreen;
use App\Http\Screens\Contracts\ChildScreenRegistry;
use App\Http\Screens\Data\PagePanelData;
use Domain\Scripts\Data\ScriptCompilationData;
use Domain\Scripts\Data\ScriptVocabularyData;
use Domain\Scripts\Events\ScriptEvent;
use Domain\Scripts\Http\Pages\ScriptCompilationPage;
use Domain\Scripts\Http\Requests\ScriptRequest;
use Domain\Scripts\Http\Resolvers\ScriptCompilationDataResolver;
use Domain\Scripts\Http\Resolvers\ScriptResourceResolver;
use Domain\Scripts\Http\Resolvers\ScriptVocabularyDataResolver;
use Domain\Scripts\Resources\ScriptResource;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * The page object of a script in its editor with one panel open beside it. Each panel is a child page of its own, which
 * any domain may add.
 */
#[ParentPage(ScriptCompilationPage::class)]
abstract class ScriptPanelPageLayout extends ScriptsPageLayout implements ChildScreen
{
    use HasRecordReader;

    #[Hidden, FromContainer(ScriptRequest::class)]
    public ScriptRequest $request;

    #[Hidden, FromContainer(ChildScreenRegistry::class)]
    public ChildScreenRegistry $childScreens;

    #[KeptValue('script')]
    #[RecordReader(ScriptRequest::class)]
    public LiveProp|RecordReaderData $reader;

    #[KeptValue('script')]
    #[DataResolver(ScriptVocabularyDataResolver::class)]
    public ClosureLazy|ScriptVocabularyData $vocabulary;

    #[KeptValue('script')]
    #[DataResolver(ScriptResourceResolver::class, reloadSignals: [ScriptEvent::class])]
    public LiveProp|ScriptResource $script;

    #[KeptValue('script')]
    #[DataResolver(ScriptCompilationDataResolver::class, reloadSignals: [ScriptEvent::class])]
    public LiveProp|ScriptCompilationData $compilation;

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
    #[Override]
    final protected function isListHidden(): bool
    {
        return true;
    }

    /**
     * The script's own reader, which edits its source.
     *
     * @return Option<PageComponentData>
     */
    #[Override]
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
            'key' => 'script',
            'label' => __('scripts.panel.panel_of.label'),
            'tabs' => $this->childScreens->tabsOf(self::class, ['script' => $this->request->recordId()]),
            'openKey' => static::key(),
            'component' => static::panelComponent(),
        ]);
    }
}
