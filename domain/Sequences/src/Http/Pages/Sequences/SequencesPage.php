<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\Pages\Sequences;

use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\Dtos\ListSubject;
use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Layouts\ListPage\ListPageLayout;
use App\Engine\Pages\Enums\Icon;
use App\Deprecated\Http\Pages\ListPage\Concerns\MakesItemsOneByOne;
use App\Deprecated\Http\Pages\ListPage\Data\ListPageItemData;
use App\Deprecated\Http\Pages\ListPage\Data\PageActionData;
use App\Deprecated\Http\Pages\ListPage\Data\PageActionSetData;
use App\Deprecated\Http\Pages\ListPage\Data\PageNoticeData;
use Domain\Sequences\Data\SequenceEditorSectionData;
use Domain\Sequences\Http\Pages\Sequences\Resolvers\SequenceCanDraftDataResolver;
use Domain\Sequences\Http\Pages\Sequences\Resolvers\SequenceCanReadRunsDataResolver;
use Domain\Sequences\Http\Pages\Sequences\Resolvers\SequenceDetailDataResolver;
use Domain\Sequences\Http\Pages\Sequences\Resolvers\SequenceEditorDataResolver;
use Domain\Sequences\Http\Pages\Sequences\Resolvers\SequenceIdDataResolver;
use Domain\Sequences\Http\View\SequenceDetail;
use Domain\Sequences\Http\View\SequenceViewList;
use Domain\Sequences\Models\Sequence;
use Illuminate\Database\Eloquent\Builder;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Sequences page: every sequence, newest first, and beside them the one chosen with its steps, or the editor of a
 * new sequence or of the chosen one's steps.
 *
 * @extends ListPageLayout<Sequence>
 *
 * @deprecated
 */
#[TypeScript]
final class SequencesPage extends ListPageLayout
{
    use MakesItemsOneByOne;

    public const string COMPONENT = 'sequences/Index';

    public const string NEW_SEQUENCE = 'sequence';

    public function __construct(
        #[DataResolver(SequenceDetailDataResolver::class)]
        public readonly ClosureLazy|SequenceDetail|Optional $selected,
        #[DataResolver(SequenceEditorDataResolver::class)]
        public readonly ClosureLazy|SequenceEditorSectionData|Optional $editor,
        #[Hidden, DataResolver(SequenceCanDraftDataResolver::class)]
        public readonly bool $canDraft,
        #[Hidden, DataResolver(SequenceCanReadRunsDataResolver::class)]
        public readonly bool $canReadRuns,
        #[Ulid]
        #[Hidden, DataResolver(SequenceIdDataResolver::class)]
        public readonly string|null $sequenceId = null,
    ) {}

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function title(): string
    {
        return 'Sequences';
    }

    protected function query(): Builder
    {
        return Sequence::query()->newestCreatedFirst();
    }

    protected function listSubjects(): array
    {
        return [ListSubject::of(PageData::Sequences)];
    }

    protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(
            Icon::Sequence,
            'No sequences yet',
            'A sequence is a list of steps an agent follows the same way each time.',
        );
    }

    protected function startNotice(): PageNoticeData
    {
        return new PageNoticeData(
            Icon::Sequence,
            'Sequences',
            'Choose a sequence to see its steps.',
        );
    }

    protected function actions(): PageActionSetData
    {
        $href = route('sequences.new', absolute: false);
        $newSequence = PageActionData::visit('New sequence', $href);

        $ways = [
            PageActionData::visit('Write the steps yourself', $href),
            PageActionData::draft('Build it with an agent', self::NEW_SEQUENCE),
        ];

        $offered = $this->canDraft ? $ways : [];

        return PageActionSetData::led($newSequence->withOptions($offered, 'More ways to make a sequence'));
    }

    protected function views(): array
    {
        return SequenceViewList::of($this->canReadRuns, SequenceViewList::SEQUENCES);
    }

    protected function selectedKey(): string|null
    {
        return $this->sequenceId;
    }

    protected function itemOf(Sequence $sequence): ListPageItemData
    {
        $resource = $sequence->asResource();
        $steps = count($sequence->stepList());
        $stepWords = $steps === 1 ? '1 step' : "{$steps} steps";
        $line = $resource->summary === '' ? $stepWords : "{$stepWords} · {$resource->summary}";
        $href = route('sequences.sequence', ['sequence' => $resource->id], false);

        return new ListPageItemData(key: $resource->id, label: $resource->name, line: $line, href: $href);
    }
}
