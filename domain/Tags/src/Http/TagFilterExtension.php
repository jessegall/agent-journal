<?php

declare(strict_types=1);

namespace Domain\Tags\Http;

use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Engine\Options\Some;
use App\Http\Filters\Contracts\ListFilterExtension;
use App\Http\Filters\ListFilterGroup;
use App\Http\Support\ListPageAddress;
use Domain\Tags\Dto\TaggableType;
use Domain\Tags\Models\Tag;
use Domain\Tags\Models\TaggedRecord;
use Domain\Tags\Support\TaggableTypeReader;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * Lets the lists of records that take tags show only the records with one tag.
 */
#[ReadsWholeTable('it counts every record of a list for the choice without a tag', ['tasks', 'notes'])]
final readonly class TagFilterExtension implements ListFilterExtension
{
    /**
     * The value of the address that holds the chosen tag.
     */
    public const string NAME = 'tag';

    /**
     * The value of the choice that leaves nothing out.
     */
    private const string ALL = 'all';

    public function __construct(private TaggableTypeReader $types) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function groupsFor(Builder $records, ListPageAddress $address): array
    {
        $model = $records->getModel();

        $taggable = array_find(
            $this->types->all(),
            static fn (TaggableType $type): bool => $type->model === $model::class,
        );

        if ($taggable === null) {
            return [];
        }

        $tags = $this->tagsOf($records, $taggable, $address->groupValue(self::NAME));

        if ($tags === []) {
            return [];
        }

        $choices = [
            self::ALL => __('tags.filter.all'),
            ...array_column($tags, 'name', 'id'),
        ];

        $counts = [
            self::ALL => $records->count(),
            ...array_column($tags, 'tagged_records_count', 'id'),
        ];

        return [
            new ListFilterGroup(
                self::NAME,
                __('tags.filter.title'),
                $choices,
                self::restrictTo(?, $taggable, ?),
                counts: $counts,
                searchHint: new Some(__('tags.filter.search')),
            ),
        ];
    }

    /**
     * The tags of the records in the list with how many have each, the most used first, and the chosen one also when
     * none has it.
     *
     * @param  Builder<covariant Model>  $records
     * @param  TaggableType  $taggable
     * @param  string  $chosenId
     * @return list<Tag>
     */
    private function tagsOf(Builder $records, TaggableType $taggable, string $chosenId): array
    {
        $recordIds = $records->clone()->reorder()->select($records->getModel()->getQualifiedKeyName());

        return Tag::query()->usedIn($taggable, $recordIds, $chosenId)->inParts()->collect()->values()->all();
    }

    /**
     * Keeps the records with the tag; all of them for the choice that leaves nothing out.
     *
     * @param  Builder<covariant Model>  $query
     * @param  TaggableType  $taggable
     * @param  string  $tagId
     */
    private static function restrictTo(Builder $query, TaggableType $taggable, string $tagId): void
    {
        if ($tagId === self::ALL) {
            return;
        }

        $tagged = TaggedRecord::queryUnder(Tag::query()->whereKey($tagId))->forType($taggable->type);

        $query->whereIn($query->getModel()->getQualifiedKeyName(), $tagged->select('record_id'));
    }
}
