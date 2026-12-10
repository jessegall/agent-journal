<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Sharing;

use App\Deprecated\Sharing\Exceptions\ShareReadRefused;
use App\Deprecated\Sharing\Exceptions\UnknownShareRelation;
use App\Deprecated\Sharing\Support\Share\ShareCursor;
use App\Deprecated\Sharing\Support\Share\ShareCursorSigner;
use App\Deprecated\Sharing\Support\Share\ShareLocation;
use App\Deprecated\Sharing\Support\Share\ShareReadPath;
use App\Deprecated\Sharing\Support\Share\ShareRecordRegistry;
use App\Deprecated\Support\Data\RecordIdentity;
use Tests\Deprecated\Commands\Sharing\SharingTestCase;
use Tests\Fixtures\Domains\ShareRegistration\ShareRegistrationDomain;
use Tests\Deprecated\Support\Sharing\RegistersShareDomains;
use Tests\Deprecated\Support\TestActorFactory;
use Tests\Deprecated\Support\TestId;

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

        $this->registerShareDomain(ShareRegistrationDomain::class);
        $this->records = $this->app->make(ShareRecordRegistry::class);
        $this->records->validateRelations();
        $this->root = TestActorFactory::record('share-registration.record', 1);
    }

    public function test_a_declared_step_leads_to_its_record(): void
    {
        $path = ShareReadPath::parse('notes/share-registration.note/'.TestId::of(2), $this->root, $this->records);

        $this->assertEquals(TestActorFactory::record('share-registration.note', 2), $path->target($this->root));
        $this->assertEquals($this->root, ShareReadPath::parse('', $this->root, $this->records)->target($this->root));
    }

    public function test_five_steps_a_circle_an_undeclared_relation_and_a_number_are_refused(): void
    {
        $five = implode('/', array_map(fn (int $number) => 'notes/share-registration.note/'.TestId::of($number), range(2, 6)));

        $this->assertThrows(
            fn () => ShareReadPath::parse($five, $this->root, $this->records),
            ShareReadRefused::class,
            ShareReadRefused::tooDeep(4)->getMessage(),
        );

        $this->assertThrows(
            fn () => ShareReadPath::parse('notes/share-registration.record/'.TestId::of(1), $this->root, $this->records),
            ShareReadRefused::class,
            'circle',
        );

        $this->assertThrows(
            fn () => ShareReadPath::parse('records/share-registration.note/'.TestId::of(2), $this->root, $this->records),
            UnknownShareRelation::class,
        );

        $this->assertThrows(
            fn () => ShareReadPath::parse('notes/share-registration.note/12', $this->root, $this->records),
            ShareReadRefused::class,
            ShareReadRefused::malformedPath()->getMessage(),
        );

        $this->assertThrows(
            fn () => ShareReadPath::parse('notes/share-registration.note', $this->root, $this->records),
            ShareReadRefused::class,
            ShareReadRefused::malformedPath()->getMessage(),
        );
    }

    public function test_a_cursor_reads_back_for_its_location_and_is_refused_after_a_scope_refresh_or_tampering(): void
    {
        $cursors = $this->app->make(ShareCursorSigner::class);
        $location = new ShareLocation(TestId::of(9), 1, '', 'notes', ShareLocation::ORDER_WRITTEN_THEN_ID);

        $text = $cursors->write(
            new ShareCursor($location, 'after-50'),
        );

        $this->assertSame('after-50', $cursors->read($text, $location)->continuation);

        $this->assertThrows(
            fn () => $cursors->read(
                $text,
                new ShareLocation(TestId::of(9), 2, '', 'notes', ShareLocation::ORDER_WRITTEN_THEN_ID),
            ),
            ShareReadRefused::class,
            ShareReadRefused::staleCursor()->getMessage(),
        );

        $this->assertThrows(
            fn () => $cursors->read(
                $text,
                new ShareLocation(TestId::of(8), 1, '', 'notes', ShareLocation::ORDER_WRITTEN_THEN_ID),
            ),
            ShareReadRefused::class,
        );

        $this->assertThrows(fn () => $cursors->read($text.'x', $location), ShareReadRefused::class);
    }
}
