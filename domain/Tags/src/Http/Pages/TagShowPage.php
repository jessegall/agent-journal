<?php

declare(strict_types=1);

namespace Domain\Tags\Http\Pages;

use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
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
use Domain\Tags\Models\Tag;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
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
     * The records with the tag by their sort, read again when a tag or one of such records changes.
     *
     * @var LiveProp|list<TagGroupData>
     */
    #[Computed]
    #[DataCollectionOf(TagGroupData::class)]
    public LiveProp|array $groups {
        get => DataResolver::liveReadWithLateEvents(
            fn (): array => $this->groupReader->groupsOf($this->request->record(), $this->viewer->actor()),
            $this->groupEvents(...),
        );
    }

    /**
     * The changes of this tag alone, and those of every record that can have it.
     *
     * @return list<string>
     */
    private function groupEvents(): array
    {
        $tag = RecordReference::to(Tag::class, $this->request->recordId());

        return array_map(DataResolver::broadcastNameAt(?, $tag), $this->groupReader->reloadSignals());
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
