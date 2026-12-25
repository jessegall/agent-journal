<?php

declare(strict_types=1);

namespace Domain\Tags\Data;

use App\Enums\Icon;
use App\Http\Data\RecordReaderData;
use Domain\Tags\Models\Tag;

/**
 * A tag as the reader beside its list shows it, built from the model.
 */
final class TagReaderData extends RecordReaderData
{
    /**
     * The tag by its name, with how many records it holds.
     */
    public static function fromTag(Tag $tag): RecordReaderData
    {
        return self::titled($tag->name)
            ->withIcon(Icon::Tag)
            ->withMeta(__('tags.reader.meta'))
            ->withFact($tag->countLine());
    }
}
