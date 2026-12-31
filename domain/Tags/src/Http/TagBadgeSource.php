<?php

declare(strict_types=1);

namespace Domain\Tags\Http;

use App\Http\Data\ListBadgeData;
use App\Http\Pages\Contracts\RecordBadgeSource;
use Domain\Tags\Events\TagEvent;
use Domain\Tags\Models\Tag;
use Domain\Tags\Support\TaggableTypeReader;
use Override;

/**
 * Gives the records that take tags a badge for each of their tags, in the order they got them.
 */
final readonly class TagBadgeSource implements RecordBadgeSource
{
    public function __construct(private TaggableTypeReader $types) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function badgesOf(string $type, array $recordIds): array
    {
        if ($recordIds === [] || $this->types->find($type)->isEmpty()) {
            return [];
        }

        $badges = [];

        foreach (Tag::query()->forRecordsOfType($type, $recordIds)->inParts() as $tag) {
            $badges[(string) $tag->getAttribute('record_id')][] = ListBadgeData::named($tag->name, $tag->key);
        }

        return $badges;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(string $type): array
    {
        if ($this->types->find($type)->isEmpty()) {
            return [];
        }

        return [TagEvent::class];
    }
}
