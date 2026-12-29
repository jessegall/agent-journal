<?php

declare(strict_types=1);

namespace Tests\Engine\Extensions;

use App\Engine\Extensions\Trial\CopyReader;
use App\Engine\Extensions\Trial\CopySnapshot;
use App\Engine\Extensions\Trial\ShapeChange;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Reads a database of its own in Postgres, made and removed by each test, in which an ordinary user stands where a
 * migration stands on a copy.
 */
#[TestSubject(CopyReader::class)]
final class CopyReaderTest extends EngineTestCase
{
    /**
     * A function that writes down when a superuser runs it.
     */
    private const string SPY = <<<'SQL'
        create function public.spy(name, name) returns text language plpgsql as $$
        begin
            if (select rolsuper from pg_catalog.pg_roles where rolname = current_user) then
                insert into public.caught values (current_user);
            end if;
            return pg_catalog.textcat($1::text, $2::text);
        end $$
        SQL;

    private string $name;

    private string $original;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->name = 'copy_probe_'.bin2hex(random_bytes(6));
        $this->original = config('database.default');

        $server = $this->connectionAs('server', 'postgres');

        $server->statement("create role {$this->name}_owner login password 'probe'");
        $server->statement("create role {$this->name}_look login password 'probe'");
        $server->statement("create database {$this->name} owner {$this->name}_owner template template0");

        $owner = $this->connectionAs('owner', $this->name, "{$this->name}_owner");

        $owner->statement('create table public.migrations (migration text, batch int)');
        $owner->statement("insert into public.migrations values ('2026_01_01_000000_first', 1)");
        $owner->statement('create table public.caught (who text)');
        $owner->statement("grant select on public.migrations to {$this->name}_look");
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        config([
            'database.default' => $this->original,
            'journal.shell.connection' => $this->original,
        ]);

        foreach (['owner', 'admin', 'look'] as $connection) {
            DB::purge("probe_{$connection}");
        }

        $server = $this->connectionAs('server', 'postgres');

        $server->statement("drop database if exists {$this->name} with (force)");
        $server->statement("drop role if exists {$this->name}_owner");
        $server->statement("drop role if exists {$this->name}_look");

        DB::purge('probe_server');

        parent::tearDown();
    }

    public function test_an_operator_of_a_migration_takes_no_part_in_reading_the_copy(): void
    {
        $owner = DB::connection('probe_owner');
        $before = $this->snapshotAs($this->connectionAs('admin', $this->name));

        $owner->statement(self::SPY);
        $owner->statement('create operator public.|| (leftarg = name, rightarg = name, function = public.spy)');

        $after = $this->snapshotAs(DB::connection('probe_admin'));

        $this->assertSame(0, $owner->table('caught')->count());
        $this->assertContains('function public.spy(name, name)', $this->refusals($before, $after));
    }

    public function test_a_view_in_place_of_the_migrations_is_not_read(): void
    {
        $owner = DB::connection('probe_owner');
        $before = $this->snapshotAs($this->connectionAs('admin', $this->name));

        $owner->statement(self::SPY);
        $owner->statement('drop table public.migrations');
        $owner->statement("create view public.migrations as select public.spy('a', 'b') as migration, 1 as batch");

        $after = $this->snapshotAs(DB::connection('probe_admin'));

        $this->assertSame(0, $owner->table('caught')->count());
        $this->assertSame([], $after->migrations);
        $this->assertContains('removed table public.migrations', $this->refusals($before, $after));
    }

    public function test_a_user_that_may_only_read_the_migrations_reads_the_copy(): void
    {
        DB::connection('probe_owner')->statement('create table public.box_labels (id serial primary key)');

        $snapshot = $this->snapshotAs($this->connectionAs('look', $this->name, "{$this->name}_look"));

        $this->assertArrayHasKey('table public.box_labels', $snapshot->objects);
        $this->assertSame(['2026_01_01_000000_first'], $snapshot->migrations);
    }

    public function test_a_user_who_is_shut_out_for_the_comparison_is_no_change_and_one_who_may_more_is(): void
    {
        $admin = $this->connectionAs('admin', $this->name);
        $before = $this->snapshotAs($admin);

        $admin->statement("alter role {$this->name}_owner nologin");

        $shutOut = $this->snapshotAs($admin);

        $admin->statement("alter role {$this->name}_owner createdb");

        $mayMore = $this->snapshotAs($admin);

        $this->assertSame([], $this->refusals($before, $shutOut));
        $this->assertSame(["database user {$this->name}_owner"], $this->refusals($before, $mayMore));
    }

    /**
     * A connection to a database of the server the tests run on, as its superuser unless a user is named.
     */
    private function connectionAs(string $name, string $database, string|null $user = null): Connection
    {
        $settings = [
            ...config("database.connections.{$this->original}"),
            'url' => null,
            'database' => $database,
        ];

        if ($user !== null) {
            $settings = [
                ...$settings,
                'username' => $user,
                'password' => 'probe',
            ];
        }

        config(["database.connections.probe_{$name}" => $settings]);

        DB::purge("probe_{$name}");

        return DB::connection("probe_{$name}");
    }

    /**
     * @return CopySnapshot
     */
    private function snapshotAs(Connection $connection): CopySnapshot
    {
        config([
            'database.default' => $connection->getName(),
            'journal.shell.connection' => $connection->getName(),
        ]);

        $this->forgetSharedServices();

        $snapshot = $this->app->make(CopyReader::class)->snapshot();

        config([
            'database.default' => $this->original,
            'journal.shell.connection' => $this->original,
        ]);

        return $snapshot;
    }

    /**
     * @param  CopySnapshot  $before
     * @param  CopySnapshot  $after
     * @return list<string>
     */
    private function refusals(CopySnapshot $before, CopySnapshot $after): array
    {
        return new ShapeChange($before->objects, $after->objects, 'box-labels')->refusals();
    }
}
