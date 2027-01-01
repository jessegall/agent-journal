<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject('scripts/lib/dumps.sh')]
final class LinkDumpTest extends EngineTestCase
{
    private const array SHARED_TABLES = ['shared_links', 'shared_copies'];

    public function test_a_dump_leaves_out_the_rows_of_every_link_table(): void
    {
        $options = $this->shell('printf %s "$DUMP_WITHOUT_LINKS"');

        foreach (['artifact_links', 'artifact_releases', ...self::SHARED_TABLES] as $table) {
            $this->assertStringContainsString("--exclude-table-data=public.{$table}", $options);
        }
    }

    public function test_a_restore_empties_the_shared_links_and_copies(): void
    {
        $this->seedLink();

        DB::unprepared($this->shell('print_link_clearing'));

        foreach ([...self::SHARED_TABLES, 'shared_link_lease'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
    }

    public function test_a_dump_from_before_the_shared_links_is_restored_too(): void
    {
        foreach (self::SHARED_TABLES as $table) {
            Schema::drop($table);
        }

        DB::unprepared($this->shell('print_link_clearing'));

        $this->assertSame(1, DB::table('artifact_link_lease')->count());
    }

    /**
     * A link with its copy.
     */
    #[WritesRecords('No command makes a link yet, and a restore has to empty the rows a dump may still hold.')]
    private function seedLink(): void
    {
        DB::table('shared_copies')->insert($this->copy());
        DB::table('shared_links')->insert($this->link());
        DB::table('shared_link_lease')->insert(['id' => 'journal', 'revision' => 3]);
    }

    /**
     * What the shell prints for the statement, with the dump library read.
     */
    private function shell(string $statement): string
    {
        $script = '. "$1/scripts/lib/dumps.sh"; '.$statement;

        return Process::run(['/bin/sh', '-c', $script, 'dumps', base_path()])->throw()->output();
    }

    /**
     * @return array<string, string|int>
     */
    private function copy(): array
    {
        return [
            'id' => '01kaaaaaaaaaaaaaaaaaaaaaaa',
            'record_type' => 'document',
            'record_id' => '01kbbbbbbbbbbbbbbbbbbbbbbb',
            'owner_actor_id' => 'user:1',
            'source_fingerprint' => str_repeat('a', 64),
            'origin' => 'https://journal.example',
            'door' => 'direct',
            'writer_rules' => 'fixture',
            'safety_number' => 1,
            'manifest_hash' => str_repeat('b', 64),
            'bytes' => 1,
            'digest' => str_repeat('c', 64),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function link(): array
    {
        return [
            'id' => (string) Str::ulid(),
            'record_type' => 'document',
            'record_id' => '01kbbbbbbbbbbbbbbbbbbbbbbb',
            'issuer_actor_id' => 'user:1',
            'generation' => 1,
            'copy_id' => '01kaaaaaaaaaaaaaaaaaaaaaaa',
            'never_ends' => true,
            'operation_id' => (string) Str::uuid(),
            'operation_digest' => str_repeat('d', 64),
            'receipt' => '{}',
            'issued_at' => now(),
        ];
    }
}
