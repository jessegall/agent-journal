<?php

declare(strict_types=1);

namespace Domain\Tags\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Http\Actions\ReaderActionAddress;
use Domain\Tags\Commands\JoinTags\JoinTagsCommand;
use Domain\Tags\Commands\RenameTag\RenameTagCommand;
use Domain\Tags\Data\JoinChoiceData;
use Domain\Tags\Data\TagDialogData;
use Domain\Tags\Models\Tag;
use Domain\Tags\Models\TaggedRecord;
use Domain\Tags\Resources\TagResource;

/**
 * Reads what the dialogs that rename and join a tag show: the tag, and every other one the viewer finds.
 */
final readonly class JoinChoiceReader
{
    public function __construct(private TagUseReader $uses) {}

    /**
     * The tag under the title, with the other tags, the most used first.
     */
    public function dialogOf(TagResource $tag, string $title, Actor $viewer): TagDialogData
    {
        $count = $this->uses->totalOf($tag->id, $viewer);
        $addedCounts = self::countsAddedTo($tag, $viewer);
        $choices = [];

        foreach (Tag::query()->mostUsedFirst($viewer)->whereKeyNot($tag->id)->inParts() as $other) {
            $added = Option::fromArraysValue($addedCounts, $other->id)->getOrElse(0);

            $choices[] = JoinChoiceData::from([
                'id' => $other->id,
                'name' => $other->name,
                'key' => $other->key,
                'count' => $other->tagged_records_count,
                'joinedCount' => $count + $added,
                'joinHref' => ReaderActionAddress::of(JoinTagsCommand::class, $tag->id, [
                    'into' => $other->id,
                    'notice' => __('tags.join_dialog.joined', [
                        'name' => $tag->name,
                        'into' => $other->name,
                    ]),
                ]),
            ]);
        }

        return TagDialogData::from([
            'title' => $title,
            'name' => $tag->name,
            'count' => $count,
            'renameHref' => ReaderActionAddress::of(RenameTagCommand::class, $tag->id, ReaderActionAddress::QUIET),
            'choices' => $choices,
        ]);
    }

    /**
     * How many records without the tag each other one has, by its id.
     *
     * @param  TagResource  $tag
     * @param  Actor  $viewer
     * @return array<string, int>
     */
    private static function countsAddedTo(TagResource $tag, Actor $viewer): array
    {
        return TaggedRecord::queryUnder(Tag::query()->whereKeyNot($tag->id))
            ->shownTo($viewer)
            ->withoutTag($tag->id)
            ->countedByTag()
            ->orderBy('tag_id')
            ->inParts()
            ->pluck('tagged_records_count', 'tag_id')
            ->all();
    }
}
