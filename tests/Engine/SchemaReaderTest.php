<?php

declare(strict_types=1);

namespace Tests\Engine;

use Illuminate\Support\Facades\DB;
use Tests\Everything\Inputs\SchemaReader;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The walks ask for the same tables in every test, and read each once for a process.
 */
#[TestSubject(SchemaReader::class)]
final class SchemaReaderTest extends EngineTestCase
{
    private const int TESTS = 10;

    public function test_ten_tests_read_the_schema_once(): void
    {
        $reads = 0;

        DB::listen(static function ($query) use (&$reads): void {
            $reads += str_contains($query->sql, 'pg_') ? 1 : 0;
        });

        $first = $this->read();
        $once = $reads;

        foreach (range(2, self::TESTS) as $ignored) {
            $this->assertSame($first, $this->read());
        }

        $this->assertGreaterThan(0, $once);
        $this->assertSame($once, $reads);
    }

    /**
     * What one test asks of the schema.
     *
     * @return array{int, bool, bool}
     */
    private function read(): array
    {
        $schema = new SchemaReader(DB::connection());

        return [
            count($schema->foreignKeys('messages')),
            $schema->hasColumns('messages', ['id', 'created_at']),
            in_array('messages', $schema->tables(), true),
        ];
    }
}
