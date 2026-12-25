<?php

declare(strict_types=1);

namespace Domain\Tags\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Http\Actions\ReaderActionAddress;
use Domain\Tags\Commands\JoinTags\JoinTagsCommand;
use Domain\Tags\Commands\RenameTag\RenameTagCommand;
use Domain\Tags\Data\JoinChoiceData;
use Domain\Tags\Data\TagDialogData;
use Domain\Tags\Models\Tag;
use Domain\Tags\Models\TaggedRecord;

/**
 * Reads what the dialogs that rename and join a tag show: the tag, and every other one the viewer finds.
 */
final readonly class JoinChoiceReader
{
    public function __construct(private TagUseReader $uses) {}

    /**
     * The tag under the title, with the other tags, the most used first.
     */
    public function dialogOf(Tag $tag, string $title, Actor $viewer): TagDialogData
    {
        $count = $this->uses->totalOf($tag->id, $viewer);
        $sharedCounts = self::countsSharedWith($tag, $viewer);
        $choices = [];

        foreach (Tag::query()->mostUsedFirst($viewer)->whereKeyNot($tag->id)->get() as $other) {
            $shared = $sharedCounts[$other->id] ?? 0;

            $choices[] = JoinChoiceData::from([
                'id' => $other->id,
                'name' => $other->name,
                'key' => $other->key,
                'count' => $other->tagged_records_count,
                'joinedCount' => $other->tagged_records_count + $count - $shared,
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
     * How many of the records of the tag have each other tag too, by its id.
     *
     * @param  Tag  $tag
     * @param  Actor  $viewer
     * @return array<string, int>
     */
    private static function countsSharedWith(Tag $tag, Actor $viewer): array
    {
        return TaggedRecord::queryUnder(Tag::query()->whereKeyNot($tag->id))
            ->shownTo($viewer)
            ->withTag($tag)
            ->countedByTag()
            ->pluck('tagged_records_count', 'tag_id')
            ->all();
    }
}
