<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Models;

use Domain\JournalLinks\Models\GuestLink;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * What a guest link shows of itself outside its domain.
 */
#[TestSubject(GuestLink::class)]
final class GuestLinkTest extends EngineTestCase
{
    public function test_a_link_is_sent_out_by_its_id_alone(): void
    {
        $columns = Schema::getColumnListing(new GuestLink()->getTable());

        $this->assertEqualsCanonicalizing(['id', ...new GuestLink()->getHidden()], $columns);
    }
}
