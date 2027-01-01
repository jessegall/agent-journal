<?php

declare(strict_types=1);

namespace Tests\Engine\Sharing;

use App\Engine\Sharing\Models\SharedLinkLease;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;
use Tests\Support\SeedsSharedLinks;

#[TestSubject('app/Engine/Records/migrations/2028_01_15_100000_let_the_viewer_read_shared_copies.php')]
final class SharedGrantTest extends EngineTestCase
{
    use SeedsSharedLinks;

    public function test_the_viewer_reads_the_approved_copy_at_its_bound_address_position_and_generation(): void
    {
        $this->leaseShared();
        $seeded = $this->seededLink((string) Str::ulid());

        $first = $this->grant();

        $this->assertSame([$seeded['copy'], 1, 5], [$first[0]->release_id, $first[0]->generation, $first[0]->length]);
        $this->assertSame(
            ['kind' => 'reader', 'title' => 'Orders', 'position' => 1],
            $this->shownOf($first[0]->display),
        );
        $this->assertCount(1, $this->grant(release: $seeded['copy'], generation: 1));
        $this->assertSame([], $this->grant(release: $seeded['copy'], generation: 2));
        $this->assertSame([], $this->grant(release: (string) Str::ulid(), generation: 1));
        $this->assertSame([], $this->grant(origin: 'https://other.example'));
        $this->assertSame([], $this->grant(door: 'tunnel'));
        $this->assertSame([], $this->grant(position: 2));
        $this->assertSame([], $this->grant(build: 'next'));
        $this->assertSame([], $this->grant(key: 'another key'));
    }

    /**
     * @param  array<string, mixed>  $link
     * @param  array<string, mixed>  $copy
     */
    #[TestWith([['expires_at' => '2000-01-01 00:00:00'], []], 'expired')]
    #[TestWith([['ended_at' => '2000-01-01 00:00:00'], []], 'ended')]
    #[TestWith([[], ['approved_at' => null]], 'a review nobody approved')]
    #[TestWith([[], ['safety_number' => 0]], 'a copy older than the oldest safe one')]
    #[TestWith([[], ['origin' => 'https://other.example']], 'a copy made for another address')]
    public function test_the_viewer_reads_nothing_of_a_link_that_is_not_open(array $link, array $copy): void
    {
        $this->leaseShared();
        $this->seededLink((string) Str::ulid(), $link, $copy);

        $this->assertSame([], $this->grant());
    }

    public function test_a_link_that_never_ends_stays_open(): void
    {
        $this->leaseShared();
        $this->seededLink((string) Str::ulid(), ['never_ends' => true, 'expires_at' => null]);

        $this->assertCount(1, $this->grant());
    }

    #[WritesRecords('No command leases without the type of documents while Documents are on.')]
    public function test_the_viewer_reads_nothing_of_a_type_the_lease_leaves_out_or_under_a_lease_that_stands_still(): void
    {
        $this->leaseShared();
        $this->seededLink((string) Str::ulid());

        DB::table('shared_link_lease')->update(['types' => json_encode(['test_library_shelf'])]);
        $this->assertSame([], $this->grant());

        $this->leaseShared();
        $this->assertCount(1, $this->grant());

        SharedLinkLease::pause();
        $this->assertSame([], $this->grant());
    }

    public function test_a_link_with_a_password_says_so_and_opens_only_with_what_the_password_gives(): void
    {
        $this->leaseShared();
        $password = hash('sha256', 'the password');
        $seeded = $this->seededLink((string) Str::ulid(), ['password_digest' => $password]);

        $this->assertTrue($this->asks(self::SHARED_ORIGIN));
        $this->assertFalse($this->asks('https://other.example'));
        $this->assertSame([], $this->grant());
        $this->assertSame([], $this->grant(password: hash('sha256', 'a guess')));
        $this->assertCount(1, $this->grant(password: $password));
        $this->assertCount(1, $this->grant(release: $seeded['copy'], generation: 1));
    }

    public function test_the_viewer_has_only_the_two_reads_and_nobody_else_may_call_them(): void
    {
        $access = DB::selectOne(<<<'SQL'
            SELECT has_table_privilege('artifact_viewer', 'public.shared_links', 'SELECT') AS links,
                   has_table_privilege('artifact_viewer', 'public.shared_copies', 'SELECT') AS copies,
                   has_table_privilege('artifact_viewer', 'public.shared_link_lease', 'SELECT') AS lease,
                   has_function_privilege('artifact_viewer',
                       'artifact_viewer.read_copy(text,text,text,integer,text,bigint,text,text)', 'EXECUTE') AS read,
                   (SELECT count(*) FROM pg_proc AS p, aclexplode(p.proacl) AS a
                    WHERE p.proname IN ('read_copy', 'asks_copy_password') AND a.grantee = 0) AS everybody,
                   (SELECT count(*) FROM pg_proc WHERE proname IN ('read_copy', 'asks_copy_password')
                    AND prosecdef AND proconfig = ARRAY['search_path=pg_catalog, pg_temp']) AS fixed
            SQL);

        $this->assertSame(
            [false, false, false, true, 0, 2],
            [$access->links, $access->copies, $access->lease, $access->read, $access->everybody, $access->fixed],
        );
    }

    /**
     * What the first answer says of the page it shows.
     *
     * @return array<string, mixed>
     */
    private function shownOf(string $display): array
    {
        $shown = json_decode($display, true);

        return ['kind' => $shown['kind'], 'title' => $shown['title'], 'position' => $shown['screens'][0]['position']];
    }

    /**
     * Whether the viewer is told at the address that the link asks for a password.
     */
    private function asks(string $origin): bool
    {
        return $this->asViewer('SELECT artifact_viewer.asks_copy_password(?, ?, ?, ?) AS asks', [
            hash('sha256', self::SHARED_KEY),
            $origin,
            'direct',
            'fixture',
        ])[0]->asks;
    }

    /**
     * What the viewer's login reads of the link.
     *
     * @return list<object>
     */
    private function grant(
        string $key = self::SHARED_KEY,
        string $origin = self::SHARED_ORIGIN,
        string $door = 'direct',
        int $position = 1,
        string|null $release = null,
        int|null $generation = null,
        string $build = 'fixture',
        string|null $password = null,
    ): array {
        return $this->asViewer('SELECT * FROM artifact_viewer.read_copy(?, ?, ?, ?, ?, ?, ?, ?)', [
            hash('sha256', $key),
            $origin,
            $door,
            $position,
            $release,
            $generation,
            $build,
            $password,
        ]);
    }

    /**
     * Runs the query as the viewer's own login.
     *
     * @param  string  $statement
     * @param  list<mixed>  $values
     * @return list<object>
     */
    private function asViewer(string $statement, array $values): array
    {
        return DB::transaction(static function () use ($statement, $values): array {
            DB::statement('SET LOCAL ROLE artifact_viewer');

            try {
                return DB::select($statement, $values);
            } finally {
                DB::statement('RESET ROLE');
            }
        });
    }
}
