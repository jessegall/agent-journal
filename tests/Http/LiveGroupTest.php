<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Records\RecordReference;
use App\Http\Live\LiveGroup;
use App\Http\Live\RecordScopedGroup;
use App\Http\Live\UnsentGroup;
use Illuminate\Database\Eloquent\Relations\Relation;
use Override;
use Tests\Engine\Fixtures\Box;
use Tests\Engine\Fixtures\BoxContentEvent;
use Tests\Engine\Fixtures\BoxEmptied;
use Tests\Engine\Fixtures\BoxEvent;
use Tests\Engine\Fixtures\BoxMoveEvent;
use Tests\Engine\Fixtures\BoxOpened;
use Tests\Engine\TestDomainTestCase;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(LiveGroup::class)]
final class LiveGroupTest extends TestDomainTestCase
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Relation::morphMap(['test_box' => Box::class]);
    }

    public function test_an_event_is_named_by_its_group_and_at_every_record_it_happened_in(): void
    {
        $this->assertSame(
            ['BoxContentEvent', 'BoxContentEvent@test_box:one'],
            LiveGroup::broadcastNamesOf(new BoxOpened('one')),
        );

        $this->assertSame(
            ['BoxMoveEvent@test_box:two', 'BoxMoveEvent@test_box:three', 'BoxMoveEvent@test_box:one'],
            LiveGroup::broadcastNamesOf(new BoxEmptied('one', ['two', 'three', 'two'])),
        );
    }

    public function test_a_page_listens_at_its_record_for_each_group_that_happens_in_such_records(): void
    {
        $box = RecordReference::to(Box::class, 'one');
        $groups = [BoxContentEvent::class, BoxMoveEvent::class, BoxEvent::class];

        $this->assertSame(
            ['BoxContentEvent@test_box:one', 'BoxMoveEvent@test_box:one', 'BoxEvent'],
            LiveGroup::listenedNamesAt($groups, [$box, new RecordReference('actor', 'one')]),
        );

        $this->assertSame(['BoxEvent'], LiveGroup::listenedNamesAt($groups, []));
    }

    public function test_a_page_about_another_record_listens_to_the_whole_group_unless_it_is_record_scoped(): void
    {
        $actor = new RecordReference('actor', 'one');

        $this->assertSame('BoxContentEvent', LiveGroup::listenedNameAt(BoxContentEvent::class, $actor));

        $this->expectException(RecordScopedGroup::class);

        LiveGroup::listenedNameAt(BoxMoveEvent::class, $actor);
    }

    public function test_a_page_cannot_listen_for_an_event_itself_as_only_its_groups_are_sent(): void
    {
        $box = RecordReference::to(Box::class, 'one');

        $this->assertThrows(static fn () => LiveGroup::listenedNameOf(BoxOpened::class), UnsentGroup::class);
        $this->assertThrows(static fn () => LiveGroup::listenedNameAt(BoxOpened::class, $box), UnsentGroup::class);
        $this->assertThrows(static fn () => LiveGroup::listenedNamesAt([BoxOpened::class], [$box]), UnsentGroup::class);
    }
}
