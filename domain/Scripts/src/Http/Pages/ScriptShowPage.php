<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Pages;

use App\Http\Attributes\DataResolver;
use App\Http\Attributes\RecordReader;
use App\Http\Data\PageComponentData;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\HasRecordReader;
use Domain\Scripts\Data\ScriptCompilationData;
use Domain\Scripts\Data\ScriptTestPanelData;
use Domain\Scripts\Data\ScriptVocabularyData;
use Domain\Scripts\Events\ScriptEvent;
use Domain\Scripts\Http\Layouts\ScriptsPageLayout;
use Domain\Scripts\Http\Requests\ScriptRequest;
use Domain\Scripts\Http\Resolvers\ScriptCompilationDataResolver;
use Domain\Scripts\Http\Resolvers\ScriptResourceResolver;
use Domain\Scripts\Http\Resolvers\ScriptRevisionNumberResolver;
use Domain\Scripts\Http\Resolvers\ScriptTestPanelDataResolver;
use Domain\Scripts\Http\Resolvers\ScriptVocabularyDataResolver;
use Domain\Scripts\Resources\ScriptResource;
use Inertia\LiveProp;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One script beside the list, with the editor of its source. Opening it changes nothing.
 */
#[TypeScript]
final class ScriptShowPage extends ScriptsPageLayout
{
    use HasRecordReader;

    #[Hidden, FromContainer(ScriptRequest::class)]
    public ScriptRequest $request;

    #[RecordReader(ScriptRequest::class)]
    public ClosureLazy|RecordReaderData $reader;

    #[DataResolver(ScriptVocabularyDataResolver::class)]
    public ClosureLazy|ScriptVocabularyData $vocabulary;

    #[DataResolver(ScriptResourceResolver::class)]
    public ClosureLazy|ScriptResource $script;

    #[DataResolver(ScriptCompilationDataResolver::class)]
    public ClosureLazy|ScriptCompilationData $compilation;

    #[DataResolver(ScriptRevisionNumberResolver::class)]
    public ClosureLazy|int $revisionNumber;

    /**
     * @var LiveProp|ScriptTestPanelData|null
     */
    #[DataResolver(ScriptTestPanelDataResolver::class, invalidatedBy: [ScriptEvent::class])]
    public LiveProp|ScriptTestPanelData|null $test;

    /**
     * The script's own reader, which edits its source.
     *
     * @return Option<PageComponentData>
     */
    protected function slotComponent(): Option
    {
        return self::relativeComponent('components/reader/ScriptReader');
    }
}
