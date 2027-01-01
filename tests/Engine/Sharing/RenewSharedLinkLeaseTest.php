<?php

declare(strict_types=1);

namespace Tests\Engine\Sharing;

use App\Engine\Sharing\Commands\PauseSharedLinkLease\PauseSharedLinkLeaseCommand;
use App\Engine\Sharing\Commands\RenewSharedLinkLease\RenewSharedLinkLeaseCommand;
use App\Engine\Sharing\Dto\LinkAddress;
use App\Engine\Sharing\Enums\LinkDoor;
use App\Engine\Sharing\Models\SharedLinkLease;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;
use Tests\Support\SeedsSharedLinks;

#[TestSubject(RenewSharedLinkLeaseCommand::class)]
final class RenewSharedLinkLeaseTest extends EngineTestCase
{
    use SeedsSharedLinks;

    public function test_a_renewal_that_read_the_lease_before_a_pause_changes_nothing(): void
    {
        $this->renew(revision: 0);

        $stale = SharedLinkLease::currentRevision();

        $this->dispatch(new PauseSharedLinkLeaseCommand());
        $this->renew(revision: $stale);

        $this->assertSame(0, SharedLinkLease::query()->running()->count());

        $this->renew(revision: SharedLinkLease::currentRevision());

        $this->assertSame(1, SharedLinkLease::query()->running()->count());
    }

    public function test_a_new_address_ends_the_links_of_the_old_one_and_drops_its_reviews(): void
    {
        $this->renew(revision: 0);
        $seeded = $this->seededLink((string) Str::ulid());
        $review = $this->seededCopy((string) Str::ulid(), ['approved_at' => null]);

        $this->renew(SharedLinkLease::currentRevision());
        $this->assertLinkOpen($seeded['link']);

        $this->renew(SharedLinkLease::currentRevision(), 'https://elsewhere.example');

        $this->assertLinkEnded($seeded['link'], 'address_left');
        $this->assertDatabaseMissing('shared_copies', ['id' => $review]);
    }

    #[WritesRecords('A lease of a journal whose oldest safe copy was lower, before the number was raised.')]
    public function test_a_raised_safety_number_ends_the_links_of_older_copies_and_a_new_writer_drops_reviews(): void
    {
        $this->renew(revision: 0);
        DB::table('shared_link_lease')->update(['oldest_safe_copy' => 0, 'writer_rules' => 'an older writer']);
        $unsafe = $this->seededLink((string) Str::ulid(), [], ['safety_number' => 0]);
        $safe = $this->seededLink((string) Str::ulid(), ['key_digest' => str_repeat('1', 64)]);
        $review = $this->seededCopy((string) Str::ulid(), ['approved_at' => null]);

        $this->renew(SharedLinkLease::currentRevision());

        $this->assertLinkEnded($unsafe['link'], 'updated');
        $this->assertLinkOpen($safe['link']);
        $this->assertDatabaseMissing('shared_copies', ['id' => $review]);
    }

    /**
     * Renews the lease for a minute.
     */
    private function renew(int $revision, string $origin = 'https://journal.example'): void
    {
        $address = new LinkAddress($origin, LinkDoor::Direct);

        $this->dispatch(new RenewSharedLinkLeaseCommand($address, 60, $revision, 'fixture'));
    }
}
