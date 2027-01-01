<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Engine\Sharing\Commands\RenewSharedLinkLease\RenewSharedLinkLeaseCommand;
use App\Engine\Sharing\Dto\LinkAddress;
use App\Engine\Sharing\Enums\LinkDoor;
use App\Engine\Sharing\Models\SharedLinkLease;
use App\Engine\Sharing\ReaderRules;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\WritesRecords;

/**
 * An approved copy with its open link, and the lease the viewer reads them under.
 */
trait SeedsSharedLinks
{
    private const string SHARED_ORIGIN = 'https://journal.example';

    private const string SHARED_KEY = 'the key of the link';

    /**
     * Leases the address to the viewer of the build.
     */
    private function leaseShared(string $origin = self::SHARED_ORIGIN, string $build = 'fixture'): void
    {
        $address = new LinkAddress($origin, LinkDoor::Direct);
        $revision = SharedLinkLease::currentRevision();

        $this->dispatch(new RenewSharedLinkLeaseCommand($address, 60, $revision, $build));
    }

    /**
     * A copy of the record that no link shows, approved unless the columns say otherwise, and its id.
     *
     * @param  string  $recordId
     * @param  array<string, mixed>  $copy  columns of the copy that differ
     * @return string
     */
    #[WritesRecords('A copy in a state no command leaves one in, such as one of an older writer.')]
    private function seededCopy(string $recordId, array $copy = []): string
    {
        $copyId = Str::lower((string) Str::ulid());

        DB::table('shared_copies')->insert([
            'id' => $copyId,
            'record_type' => 'document',
            'record_id' => $recordId,
            'owner_actor_id' => 'user:1',
            'source_fingerprint' => str_repeat('a', 64),
            'origin' => self::SHARED_ORIGIN,
            'door' => 'direct',
            'writer_rules' => 'fixture',
            'safety_number' => ReaderRules::OLDEST_SAFE_COPY,
            'manifest_hash' => str_repeat('b', 64),
            'bytes' => 5,
            'digest' => hash('sha256', 'hello'),
            'title' => 'Orders',
            'approved_at' => now(),
            ...$copy,
        ]);

        return $copyId;
    }

    /**
     * An approved copy of the record with the link that shows it, and the id of each.
     *
     * @param  string  $recordId
     * @param  array<string, mixed>  $link  columns of the link that differ
     * @param  array<string, mixed>  $copy  columns of the copy that differ
     * @return array{link: string, copy: string}
     */
    #[WritesRecords('A link in a state no command leaves one in, such as an expired or an unapproved one.')]
    private function seededLink(string $recordId, array $link = [], array $copy = []): array
    {
        $copyId = $this->seededCopy($recordId, $copy);
        $linkId = Str::lower((string) Str::ulid());

        DB::table('shared_links')->insert([
            'id' => $linkId,
            'record_type' => 'document',
            'record_id' => $recordId,
            'issuer_actor_id' => 'user:1',
            'generation' => 1,
            'copy_id' => $copyId,
            'key_digest' => hash('sha256', self::SHARED_KEY),
            'never_ends' => false,
            'expires_at' => now()->addDay(),
            'operation_id' => (string) Str::uuid(),
            'operation_digest' => str_repeat('d', 64),
            'receipt' => '{}',
            'issued_at' => now(),
            ...$link,
        ]);

        return ['link' => $linkId, 'copy' => $copyId];
    }

    /**
     * Refuses a link that still opens, or one that ended for another reason.
     */
    private function assertLinkEnded(string $linkId, string $reason): void
    {
        $this->assertDatabaseHas('shared_links', [
            'id' => $linkId,
            'end_reason' => $reason,
            'key_digest' => null,
            'password_digest' => null,
            'copy_id' => null,
            'generation' => 2,
        ]);
    }

    /**
     * Refuses a link that no longer opens.
     */
    private function assertLinkOpen(string $linkId): void
    {
        $this->assertDatabaseHas('shared_links', ['id' => $linkId, 'ended_at' => null, 'generation' => 1]);
    }
}
