<?php

declare(strict_types=1);

namespace Domain\Tags\Mcp;

use App\Engine\Records\RecordReference;
use App\Mcp\Contracts\OverviewExtension;
use Domain\Tags\Models\Tag;
use Domain\Tags\Support\TaggableTypeReader;
use Override;

/**
 * Adds the tags of a record to its overview, by their names.
 */
final readonly class TagsOverviewExtension implements OverviewExtension
{
    public function __construct(private TaggableTypeReader $types) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fieldsOf(RecordReference $record): array
    {
        if ($this->types->find($record->type)->isEmpty()) {
            return [];
        }

        return ['tags' => Tag::query()->forRecord($record)->pluck('tags.name')->all()];
    }
}
