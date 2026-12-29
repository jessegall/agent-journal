<?php

declare(strict_types=1);

namespace Domain\Tags\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\RootModel;
use App\Engine\Options\Option;
use Domain\Tags\Attributes\TakesTags;
use Domain\Tags\Dto\TaggableType;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads which sorts of record take tags, from the models of the enabled domains.
 */
#[Scoped]
final readonly class TaggableTypeReader
{
    public function __construct(private Journal $journal) {}

    /**
     * Every sort that takes tags, in the order the domains are enabled.
     *
     * @return list<TaggableType>
     */
    public function all(): array
    {
        $types = [];
        $models = $this->journal->models()->withAttribute(TakesTags::class)->implementing(RootModel::class);

        foreach ($models->all() as $model) {
            $types[] = new TaggableType(
                $model->recordType->get(),
                $model->name,
                $model->attribute(TakesTags::class),
            );
        }

        return $types;
    }

    /**
     * The sort with this type; none when its records take no tags.
     *
     * @param  string  $type
     * @return Option<TaggableType>
     */
    public function find(string $type): Option
    {
        return Option::fromValue(
            array_find($this->all(), static fn (TaggableType $taggable): bool => $taggable->type === $type),
        );
    }
}
