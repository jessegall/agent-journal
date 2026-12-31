<?php

declare(strict_types=1);

namespace Domain\Tags\Tests\Http;

use Domain\Tags\Commands\RenameTag\RenameTagCommand;
use Domain\Tags\Data\CreateTagData;
use Domain\Tags\Events\TagEvent;
use Domain\Tags\Http\TagBadgeSource;
use Domain\Tags\Tests\Support\CountsQueries;
use Domain\Tags\Tests\Support\SeedsTags;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TagBadgeSource::class)]
final class TagBadgeSourceTest extends EngineTestCase
{
    use CountsQueries;
    use SeedsTags;

    public function test_the_badges_of_many_records_are_read_in_one_query_in_the_order_they_got_them(): void
    {
        $this->actor();
        $first = $this->bookmarkReference('First');
        $second = $this->bookmarkReference('Second');
        $this->tag('update 47', $first, $second);
        $this->tag('update 48', $first);
        $source = $this->app->make(TagBadgeSource::class);
        [$type] = explode(':', $first);
        $ids = [Str::after($first, ':'), Str::after($second, ':')];
        $badges = [];

        $queries = $this->queryCountOf(function () use ($source, $type, $ids, &$badges): void {
            $badges = $source->badgesOf($type, $ids);
        });

        $this->assertSame(1, $queries);
        $this->assertSame(['update 47', 'update 48'], array_column($badges[$ids[0]], 'label'));
        $this->assertSame(['teal', 'green'], array_column(array_column($badges[$ids[0]], 'colour'), 'value'));
        $this->assertSame(['update 47'], array_column($badges[$ids[1]], 'label'));
        $this->assertSame([TagEvent::class], $source->reloadSignals($type));
    }

    public function test_a_renamed_tag_gives_its_new_name_and_a_record_without_tags_no_badge(): void
    {
        $this->actor();
        $reference = $this->bookmarkReference();
        $tag = $this->tag('spring', $reference);
        $this->dispatch(new RenameTagCommand($tag->id, CreateTagData::new(name: 'summer')));
        $source = $this->app->make(TagBadgeSource::class);
        [$type, $id] = explode(':', $reference);

        $this->assertSame(['summer'], array_column($source->badgesOf($type, [$id])[$id], 'label'));
        $this->assertSame([], $source->badgesOf($type, ['01nothing']));
    }
}
