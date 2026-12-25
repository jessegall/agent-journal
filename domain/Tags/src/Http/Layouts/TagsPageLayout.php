<?php

declare(strict_types=1);

namespace Domain\Tags\Http\Layouts;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\Data\ListSectionData;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use Domain\Tags\Enums\TagSection;
use Domain\Tags\Http\TagLandingReader;
use Domain\Tags\Models\Tag;
use Domain\Tags\Support\TagItemBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * Every tag with a record the viewer sees, the most used first: the list every tags page shows.
 *
 * @extends ListPageLayout<Tag>
 */
abstract class TagsPageLayout extends ListPageLayout
{
    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $viewer;

    #[Hidden, FromContainer(TagItemBuilder::class)]
    public TagItemBuilder $items;

    #[Hidden, FromContainer(TagLandingReader::class)]
    public TagLandingReader $landingReader;

    /**
     * The heading of the tags page.
     */
    #[Override]
    final public function title(): string
    {
        return __('tags.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function query(): ListSource
    {
        return new ListQuery(Tag::query()->mostUsedFirst($this->viewer->actor()));
    }

    /**
     * {@inheritDoc}
     *
     * @return list<ListPageItemData>
     */
    #[Override]
    final protected function itemsOf(array $records): array
    {
        return $this->items->itemsOf($records, $this->viewer->actor());
    }

    /**
     * The tags in use, and those one record has below them.
     */
    #[Override]
    final protected function sections(int $total): array
    {
        $onceCount = $this->query()->count($this->filterOnce(...))->getOrElse(0);

        return [
            ListSectionData::ofRest(TagSection::Used, TagSection::Used->label(), $total - $onceCount),
            ListSectionData::of(TagSection::Once, TagSection::Once->label(), $onceCount)->folding(),
        ];
    }

    /**
     * {@inheritDoc}
     *
     * @param  Tag  $record
     * @return Option<TagSection>
     */
    #[Override]
    final protected function sectionOf(object $record): Option
    {
        if ($record->tagged_records_count === 1) {
            return new Some(TagSection::Once);
        }

        return new Some(TagSection::Used);
    }

    /**
     * Keeps the tags one record has, among those the search leaves.
     *
     * @param  Builder<covariant Model>  $query
     */
    private function filterOnce(Builder $query): void
    {
        $query->scopes(['usedOnce']);

        foreach (Option::fromValue($this->searchWords()) as $words) {
            $query->scopes([$this->searchScope() => [$words]]);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function itemComponent(): Option
    {
        return self::relativeComponent('components/TagItem');
    }

    /**
     * The notice shown while no record has a tag.
     */
    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::of(Icon::Tag, __('tags.empty_notice.title'), __('tags.empty_notice.text'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function listHref(): string
    {
        return route('tags.index');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function landingLine(): Option
    {
        return new Some($this->landingReader->lineFor($this->viewer->actor()));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function landingSections(): array
    {
        return [$this->landingReader->usedLastBy($this->viewer->actor())];
    }
}
