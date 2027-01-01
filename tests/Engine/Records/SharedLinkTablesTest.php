<?php

declare(strict_types=1);

namespace Tests\Engine\Records;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject('app/Engine/Records/migrations/2028_01_09_100000_create_shared_link_tables.php')]
final class SharedLinkTablesTest extends EngineTestCase
{
    public function test_an_upgrade_adds_the_tables_and_the_database_refuses_crossed_repeated_and_endless_rows(): void
    {
        Schema::drop('shared_links');
        Schema::drop('shared_copies');

        (require base_path('app/Engine/Records/migrations/2028_01_09_100000_create_shared_link_tables.php'))->up();

        $record = (string) Str::ulid();
        $copy = $this->copyOf($record);

        $this->linkOf($record, ['copy_id' => $copy]);

        $this->assertRefused(fn () => $this->linkOf($record));
        $this->assertRefused(fn () => $this->linkOf((string) Str::ulid(), ['copy_id' => $copy]));
        $this->assertRefused(fn () => $this->linkOf((string) Str::ulid(), ['never_ends' => true]));
        $this->assertRefused(fn () => $this->linkOf((string) Str::ulid(), ['expires_at' => null]));
        $this->assertDatabaseCount('shared_links', 1);
    }

    public function test_the_digest_the_record_the_issuer_the_end_and_the_cleanup_are_indexed(): void
    {
        $links = array_column(Schema::getIndexes('shared_links'), 'columns');
        $copies = array_column(Schema::getIndexes('shared_copies'), 'columns');

        foreach ([['key_digest'], ['record_type', 'record_id'], ['issuer_actor_id'], ['expires_at']] as $columns) {
            $this->assertContains($columns, $links);
        }

        foreach ([['digest'], ['record_type', 'record_id'], ['owner_actor_id'], ['remove_after']] as $columns) {
            $this->assertContains($columns, $copies);
        }
    }

    /**
     * The database refuses what the closure writes.
     */
    private function assertRefused(callable $write): void
    {
        $this->assertThrows(static fn () => DB::transaction($write), QueryException::class);
    }

    /**
     * A copy of the document with the id, and the id of the copy.
     */
    #[WritesRecords('No command makes a copy without a review.')]
    private function copyOf(string $recordId): string
    {
        $id = (string) Str::ulid();

        DB::table('shared_copies')->insert([
            'id' => $id,
            'record_type' => 'document',
            'record_id' => $recordId,
            'owner_actor_id' => 'user:1',
            'source_fingerprint' => str_repeat('a', 64),
            'origin' => 'https://journal.example',
            'door' => 'direct',
            'writer_rules' => 'fixture',
            'safety_number' => 1,
            'manifest_hash' => str_repeat('b', 64),
            'bytes' => 1,
            'digest' => str_repeat('c', 64),
        ]);

        return $id;
    }

    /**
     * Writes a link to the document with the id.
     *
     * @param  string  $recordId
     * @param  array<string, mixed>  $values
     * @return void
     */
    #[WritesRecords('No command makes a link yet, and the database must refuse what none should write.')]
    private function linkOf(string $recordId, array $values = []): void
    {
        DB::table('shared_links')->insert([
            'id' => (string) Str::ulid(),
            'record_type' => 'document',
            'record_id' => $recordId,
            'issuer_actor_id' => 'user:1',
            'generation' => 1,
            'never_ends' => false,
            'expires_at' => now()->addDay(),
            'operation_id' => (string) Str::uuid(),
            'operation_digest' => str_repeat('d', 64),
            'receipt' => '{}',
            'issued_at' => now(),
            ...$values,
        ]);
    }
}
