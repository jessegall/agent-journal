<?php

declare(strict_types=1);

namespace Domain\Tags\Data;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Enums\Icon;
use App\Http\Data\RecordReaderData;
use Domain\Tags\Models\Tag;
use Domain\Tags\Support\TagUseReader;
use Illuminate\Container\Container;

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
        $viewer = Container::getInstance()->make(CurrentActor::class)->actor();
        $count = Container::getInstance()->make(TagUseReader::class)->totalOf($tag->id, $viewer);

        return self::titled($tag->name)
            ->withIcon(Icon::Tag)
            ->withMeta(__('tags.reader.meta'))
            ->withFact(trans_choice('tags.landing.records', $count));
    }
}
