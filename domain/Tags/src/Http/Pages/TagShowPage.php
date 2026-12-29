<?php

declare(strict_types=1);

namespace Domain\Tags\Http\Pages;

use App\Engine\Options\Option;
use App\Http\Attributes\DataResolver;
use App\Http\Attributes\RecordReader;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\SelectsRecord;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Tags\Data\TagGroupData;
use Domain\Tags\Http\Layouts\TagsPageLayout;
use Domain\Tags\Http\Requests\TagRequest;
use Domain\Tags\Http\Requests\TagShowRequest;
use Domain\Tags\Http\TagGroupReader;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One tag beside the list, with the newest records of each sort that have it.
 */
#[TypeScript]
#[Route('/tags/{tag}', 'tags.show')]
#[PageRequest(TagShowRequest::class)]
final class TagShowPage extends TagsPageLayout
{
    use SelectsRecord;

    #[Hidden, FromContainer(TagRequest::class)]
    public TagRequest $request;

    #[Hidden, FromContainer(TagGroupReader::class)]
    public TagGroupReader $groupReader;

    #[RecordReader(TagRequest::class)]
    public LiveProp|RecordReaderData $reader;

    /**
     * The tag's own name, for the browser's tab.
     */
    #[Computed]
    public ClosureLazy|string $title {
        get => Lazy::closure(fn (): string => $this->request->record()->name);
    }

    /**
     * The records with the tag by their sort, read again when this tag or a record shown here changes.
     *
     * @var LiveProp|list<TagGroupData>
     */
    #[Computed]
    #[DataCollectionOf(TagGroupData::class)]
    public LiveProp|array $groups {
        get => DataResolver::liveReadWithLateEvents(
            fn (): array => $this->groupReader->groupsOf($this->request->record(), $this->viewer->actor()),
            fn (): array => $this->groupReader->reloadEvents($this->request->record(), $this->viewer->actor()),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function slotComponent(): Option
    {
        return self::relativeComponent('components/TagReader');
    }
}
