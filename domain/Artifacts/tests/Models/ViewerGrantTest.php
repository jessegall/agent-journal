<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Models;

use App\Engine\Options\Some;
use Domain\Artifacts\Commands\EndArtifactLink\EndArtifactLinkCommand;
use Domain\Artifacts\Commands\IssueArtifactLink\IssueArtifactLinkCommand;
use Domain\Artifacts\Models\ArtifactLinkLease;
use Domain\Artifacts\Tests\Support\SharesByLink;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[WritesRecords('The lease build stamped by the viewer deployment')]
#[TestSubject('domain/Artifacts/database/migrations/2027_03_04_100000_allow_the_viewer_to_read_artifact_links.php')]
final class ViewerGrantTest extends EngineTestCase
{
    use SharesByLink;

    public function test_the_viewer_reads_the_current_grant_at_its_bound_address_and_position(): void
    {
        Storage::fake('artifacts');
        Storage::fake('artifact-releases');

        [, $artifact] = $this->publishedScreen();

        $this->signIn($this->actor());

        $link = $this->sharedLink($artifact);
        $release = $this->linkOf($artifact)->release_id->get();

        $this->runViewerBuild('fixture');

        $grant = $this->grant(self::ORIGIN, 'direct', 1, $release, $link->generation, 'fixture');

        $this->assertSame([$release, $link->generation], [$grant[0]->release_id, $grant[0]->generation]);
        $this->assertSame([], $this->grant(self::ORIGIN, 'tunnel', 1, $release, $link->generation, 'fixture'));
        $this->assertSame([], $this->grant('https://other.example', 'direct', 1, $release, $link->generation, 'fixture'));
        $this->assertSame([], $this->grant(self::ORIGIN, 'direct', 2, $release, $link->generation, 'fixture'));
        $this->assertSame([], $this->grant(self::ORIGIN, 'direct', 1, $release, $link->generation + 1, 'fixture'));
        $this->assertSame([], $this->grant(self::ORIGIN, 'direct', 1, $release, $link->generation, 'next'));

        $this->dispatch(new EndArtifactLinkCommand($artifact, $link->generation));
        $this->assertSame([], $this->grant(self::ORIGIN, 'direct', 1, $release, $link->generation, 'fixture'));
    }

    public function test_a_link_with_a_password_opens_only_with_what_the_password_gives(): void
    {
        Storage::fake('artifacts');
        Storage::fake('artifact-releases');

        [, $artifact] = $this->publishedScreen();

        $this->signIn($this->actor());
        $this->lease();

        $password = hash('sha256', 'the key');
        $approval = $this->approval($this->readyRelease($artifact), passwordDigest: new Some($password));
        $link = $this->dispatch(new IssueArtifactLinkCommand($artifact, $approval));

        $this->runViewerBuild('fixture');

        $this->assertTrue($this->asks(self::ORIGIN));
        $this->assertFalse($this->asks('https://other.example'));

        $opened = $this->opened($password);

        $this->assertCount(1, $opened);
        $this->assertSame(1, json_decode($opened[0]->display)->version);
        $this->assertSame([], $this->opened(hash('sha256', 'another key')));
        $this->assertSame([], $this->opened(null));

        $release = $this->linkOf($artifact)->release_id->get();
        $this->assertSame([], $this->grant(self::ORIGIN, 'direct', 1, $release, $link->generation, 'fixture'));
    }

    /**
     * Whether the viewer is told at the address that the link asks for a password.
     */
    private function asks(string $origin): bool
    {
        return $this->asViewer('SELECT artifact_viewer.asks_password(?, ?, ?, ?) AS asks', [
            hash('sha256', 'first secret'),
            $origin,
            'direct',
            'fixture',
        ])[0]->asks;
    }

    /**
     * What the viewer reads at the first opening of the link with what a password gave.
     *
     * @param  string|null  $password
     * @return list<object>
     */
    private function opened(string|null $password): array
    {
        return $this->asViewer('SELECT * FROM artifact_viewer.read_screen(?, ?, ?, 1, NULL, NULL, ?, ?)', [
            hash('sha256', 'first secret'),
            self::ORIGIN,
            'direct',
            'fixture',
            $password,
        ]);
    }

    /**
     * Writes the build of the viewer that runs on the lease of the journal.
     */
    #[WritesRecords('the build of a running viewer, which only a started viewer writes')]
    private function runViewerBuild(string $build): void
    {
        ArtifactLinkLease::query()->whereKey('journal')->update(['viewer_build' => $build]);
    }

    public function test_the_viewer_has_only_the_grant_function_for_artifact_data(): void
    {
        $access = DB::selectOne(<<<'SQL'
            SELECT has_table_privilege('artifact_viewer', 'public.artifact_links', 'SELECT') AS table_read,
                   has_table_privilege('artifact_viewer', 'public.artifact_links', 'UPDATE') AS table_write,
                   has_function_privilege(
                       'artifact_viewer',
                       'artifact_viewer.read_screen(text,text,text,integer,text,bigint,text)',
                       'EXECUTE'
                   ) AS grant_read
            SQL);

        $this->assertSame([false, false, true], [$access->table_read, $access->table_write, $access->grant_read]);
    }

    public function test_a_migrator_that_may_not_make_roles_runs_with_the_roles_and_membership_it_was_given(): void
    {
        $this->assertSame('', $this->migrateAs('NOCREATEROLE', isMember: true, areRolesThere: true));
    }

    public function test_a_migrator_that_may_make_roles_makes_the_missing_ones(): void
    {
        $this->assertSame('', $this->migrateAs('CREATEROLE', isMember: false, areRolesThere: false));
    }

    #[TestWith([false, false], 'no roles')]
    #[TestWith([true, false], 'the roles there without membership')]
    public function test_a_migrator_that_may_not_is_told_what_to_run_first(bool $areRolesThere, bool $isMember): void
    {
        $this->assertStringContainsString('provision.sql', $this->migrateAs('NOCREATEROLE', $isMember, $areRolesThere));
    }

    public function test_a_restored_database_opens_no_link_old_or_replaced_and_keeps_the_artifacts(): void
    {
        Storage::fake('artifacts');
        Storage::fake('artifact-releases');

        [, $artifact] = $this->publishedScreen();

        $this->signIn($this->actor());

        $first = $this->sharedLink($artifact);
        $firstRelease = $this->linkOf($artifact)->release_id->get();
        $second = $this->sharedLink($artifact, 'second secret');
        $release = $this->linkOf($artifact)->release_id->get();
        $files = Storage::disk('artifact-releases')->allFiles();

        DB::unprepared($this->linkClearing());

        foreach ([[$firstRelease, $first->generation], [$release, $second->generation]] as [$id, $generation]) {
            $this->assertSame([], $this->grant(self::ORIGIN, 'direct', 1, $id, $generation, 'fixture'));
        }

        $this->assertSame(0, DB::table('artifact_links')->count());
        $this->assertSame(0, DB::table('artifact_releases')->count());
        $this->assertTrue(ArtifactLinkLease::runningAddress()->isEmpty());
        $this->assertSame(1, DB::table('artifacts')->where('id', $artifact)->count());
        $this->assertSame($files, Storage::disk('artifact-releases')->allFiles());
    }

    /**
     * The statements a restore runs over the database it put back.
     */
    private function linkClearing(): string
    {
        $script = '. "$1/scripts/lib/dumps.sh"; print_link_clearing';

        return Process::run(['/bin/sh', '-c', $script, 'clearing', base_path()])->throw()->output();
    }

    /**
     * Runs the migration as a migrator of its own that owns what the journal's does, and gives what it was refused with.
     * The roles are of the whole server, so all of it is taken back.
     */
    private function migrateAs(string $right, bool $isMember, bool $areRolesThere): string
    {
        $path = base_path(
            'domain/Artifacts/database/migrations/2027_03_04_100000_allow_the_viewer_to_read_artifact_links.php',
        );

        $migration = require $path;
        $refusal = '';

        DB::beginTransaction();

        try {
            DB::unprepared('DROP FUNCTION artifact_viewer.read_screen(text, text, text, integer, text, bigint, text, text)');
            DB::unprepared('DROP FUNCTION artifact_viewer.asks_password(text, text, text, text)');
            $migration->down();

            $owner = DB::scalar('SELECT current_user');

            if (! $areRolesThere) {
                DB::unprepared('ALTER ROLE artifact_viewer RENAME TO viewer_set_aside');
                DB::unprepared('ALTER ROLE artifact_viewer_owner RENAME TO viewer_owner_set_aside');
            }

            DB::unprepared("CREATE ROLE viewer_test_migrator {$right}");
            DB::unprepared("GRANT \"{$owner}\" TO viewer_test_migrator");

            if ($isMember) {
                DB::unprepared('GRANT artifact_viewer_owner TO viewer_test_migrator');
            }

            DB::unprepared('SET LOCAL ROLE viewer_test_migrator');

            $migration->up();
        } catch (QueryException $exception) {
            $refusal = $exception->getMessage();
        } finally {
            DB::rollBack();
        }

        return $refusal;
    }

    /**
     * The grant returned to the viewer login.
     *
     * @param  string  $origin
     * @param  string  $door
     * @param  int  $position
     * @param  string  $release
     * @param  int  $generation
     * @param  string  $build
     * @return list<object>
     */
    private function grant(
        string $origin,
        string $door,
        int $position,
        string $release,
        int $generation,
        string $build,
    ): array {
        return $this->asViewer('SELECT * FROM artifact_viewer.read_screen(?, ?, ?, ?, ?, ?, ?)', [
            hash('sha256', 'first secret'),
            $origin,
            $door,
            $position,
            $release,
            $generation,
            $build,
        ]);
    }

    /**
     * What the statement gives the viewer login.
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
