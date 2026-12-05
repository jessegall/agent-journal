<?php

declare(strict_types=1);

namespace Tests\Unit\Sharing;

use App\Sharing\Exceptions\ShareReadRefused;
use App\Sharing\Exceptions\UnknownShareRelation;
use App\Sharing\Support\Share\ShareCursor;
use App\Sharing\Support\Share\ShareCursors;
use App\Sharing\Support\Share\ShareLocation;
use App\Sharing\Support\Share\ShareReadPath;
use App\Sharing\Support\Share\ShareRecordRegistry;
use App\Support\Data\RecordIdentity;
use Tests\Commands\Sharing\SharingTestCase;
use Tests\Fixtures\Domains\Pamphlets\PamphletsDomain;
use Tests\Support\Sharing\RegistersShareDomains;
use Tests\Support\TestActors;
use Tests\Support\TestIds;

/**
 * Public read paths follow only declared relations, at most four steps and never in a circle, by record ULID; page
 * cursors are signed and refused for another share, scope version or path.
 */
final class ShareReadPathTest extends SharingTestCase
{
    use RegistersShareDomains;

    private RecordIdentity $root;

    private ShareRecordRegistry $records;

    protected function setUp(): void
    {
        parent::setUp();

        $this->registerShareDomain(PamphletsDomain::class);
        $this->records = $this->app->make(ShareRecordRegistry::class);
        $this->records->checkRelations();
        $this->root = TestActors::record('pamphlets.pamphlet', 1);
    }

    public function test_a_declared_step_leads_to_its_record(): void
    {
        $path = ShareReadPath::parse('notes/pamphlets.note/'.TestIds::of(2), $this->root, $this->records);

        $this->assertEquals(TestActors::record('pamphlets.note', 2), $path->target($this->root));
        $this->assertEquals($this->root, ShareReadPath::parse('', $this->root, $this->records)->target($this->root));
    }

    public function test_five_steps_a_circle_an_undeclared_relation_and_a_number_are_refused(): void
    {
        $five = implode('/', array_map(fn (int $number) => 'notes/pamphlets.note/'.TestIds::of($number), range(2, 6)));

        $this->assertThrows(
            fn () => ShareReadPath::parse($five, $this->root, $this->records),
            ShareReadRefused::class,
            ShareReadRefused::tooDeep(4)->getMessage(),
        );

        $this->assertThrows(
            fn () => ShareReadPath::parse('notes/pamphlets.pamphlet/'.TestIds::of(1), $this->root, $this->records),
            ShareReadRefused::class,
            'circle',
        );

        $this->assertThrows(
            fn () => ShareReadPath::parse('records/pamphlets.note/'.TestIds::of(2), $this->root, $this->records),
            UnknownShareRelation::class,
        );

        $this->assertThrows(
            fn () => ShareReadPath::parse('notes/pamphlets.note/12', $this->root, $this->records),
            ShareReadRefused::class,
            ShareReadRefused::malformedPath()->getMessage(),
        );

        $this->assertThrows(
            fn () => ShareReadPath::parse('notes/pamphlets.note', $this->root, $this->records),
            ShareReadRefused::class,
            ShareReadRefused::malformedPath()->getMessage(),
        );
    }

    public function test_a_cursor_reads_back_for_its_location_and_is_refused_after_a_scope_refresh_or_tampering(): void
    {
        $cursors = $this->app->make(ShareCursors::class);
        $location = new ShareLocation(TestIds::of(9), 1, '', 'notes', ShareLocation::ORDER_WRITTEN_THEN_ID);

        $text = $cursors->write(
            new ShareCursor($location, 'after-50'),
        );

        $this->assertSame('after-50', $cursors->read($text, $location)->continuation);

        $this->assertThrows(
            fn () => $cursors->read(
                $text,
                new ShareLocation(TestIds::of(9), 2, '', 'notes', ShareLocation::ORDER_WRITTEN_THEN_ID),
            ),
            ShareReadRefused::class,
            ShareReadRefused::staleCursor()->getMessage(),
        );

        $this->assertThrows(
            fn () => $cursors->read(
                $text,
                new ShareLocation(TestIds::of(8), 1, '', 'notes', ShareLocation::ORDER_WRITTEN_THEN_ID),
            ),
            ShareReadRefused::class,
        );

        $this->assertThrows(fn () => $cursors->read($text.'x', $location), ShareReadRefused::class);
    }
}
