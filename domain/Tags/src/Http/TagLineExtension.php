<?php

declare(strict_types=1);

namespace Domain\Tags\Http;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Http\Pages\Contracts\TitleAdditionExtension;
use Domain\Tags\Data\TagLineData;
use Domain\Tags\Events\TagEvent;
use Domain\Tags\Models\Tag;
use Domain\Tags\Support\TaggableTypeReader;
use Override;

/**
 * Puts the tags of a record in the line under its title.
 */
final readonly class TagLineExtension implements TitleAdditionExtension
{
    public function __construct(private TaggableTypeReader $types) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function additionFor(RecordReference $record): Option
    {
        if ($this->types->find($record->type)->isEmpty()) {
            return new None();
        }

        $tags = Tag::query()->ofRecord($record)->get()->all();

        return new Some(TagLineData::on($record, array_values($tags)));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(RecordReference $record): array
    {
        if ($this->types->find($record->type)->isEmpty()) {
            return [];
        }

        return [TagEvent::class];
    }
}
