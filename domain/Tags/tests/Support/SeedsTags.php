<?php

declare(strict_types=1);

namespace Domain\Tags\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Records\RecordReference;
use Domain\Tags\Commands\TagRecords\TagRecordsCommand;
use Domain\Tags\Data\TagRecordsData;
use Domain\Tags\Models\Tag;
use Domain\Tags\Resources\TagResource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Fixtures\DockCards\Bookmark;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\SeedsBookmarks;

/**
 * Creates bookmarks and tags through their commands.
 */
trait SeedsTags
{
    use SeedsBookmarks;

    /**
     * The record reference of a new bookmark.
     */
    private function bookmarkReference(string $title = 'Stock list'): string
    {
        $bookmark = $this->bookmark($title);

        return RecordReference::to(Bookmark::class, $bookmark->id)->toText();
    }

    /**
     * Hides a bookmark while retaining its tags.
     */
    #[WritesRecords('A hidden record with existing tags, which the fixture has no command to make.')]
    private function hideBookmark(string $reference): void
    {
        $this->bookmarkNamedBy($reference)->hide();
    }

    /**
     * Deletes a bookmark while retaining its tag links for the test.
     */
    #[WritesRecords('A deleted record with existing tag links, which the fixture has no command to make.')]
    private function deleteBookmark(string $reference): void
    {
        $this->bookmarkNamedBy($reference)->delete();
    }

    /**
     * Loads the bookmark named by a fixture reference.
     */
    private function bookmarkNamedBy(string $reference): Bookmark
    {
        $id = Str::after($reference, ':');

        return Bookmark::query()->whereKey($id)->sole();
    }

    /**
     * Puts the tag of the name on the records.
     */
    private function tag(string $name, string ...$records): TagResource
    {
        $this->dispatch(new TagRecordsCommand(TagRecordsData::new(array_values($records), [$name], isNew: true)));

        return Tag::query()->named($name)->sole()->asResource();
    }

    /**
     * Adds more tags to a record than a single query can return.
     */
    #[WritesRecords('More tags than a test has time to create through commands.')]
    private function manyTags(string $record, int $count): void
    {
        [$type, $recordId] = explode(':', $record);
        $actorId = $this->app->make(CurrentActor::class)->actor()->actorId();
        $tags = [];
        $links = [];

        foreach (range(1, $count) as $number) {
            $id = (string) Str::ulid();
            $name = "subject {$number}";
            $tags[] = ['id' => $id, 'actor_id' => $actorId, 'name' => $name, 'key' => $name];
            $links[] = [
                'id' => (string) Str::ulid(),
                'tag_id' => $id,
                'actor_id' => $actorId,
                'record_type' => $type,
                'record_id' => $recordId,
                'created_at' => now(),
            ];
        }

        DB::table('tags')->insert($tags);
        DB::table('tagged_records')->insert($links);
    }

    /**
     * The ids of the tags of the record, the one it got first in front.
     *
     * @param  string  $record
     * @return list<string>
     */
    private function tagIdsOf(string $record): array
    {
        [$type, $id] = explode(':', $record);

        return Tag::query()->forRecord(new RecordReference($type, $id))->pluck('tags.id')->all();
    }

    /**
     * The names of the tags the viewer finds, the most used first.
     *
     * @param  Actor  $viewer
     * @return list<string>
     */
    private function namesFor(Actor $viewer): array
    {
        return Tag::query()->mostUsedFirst($viewer)->pluck('name')->all();
    }
}
