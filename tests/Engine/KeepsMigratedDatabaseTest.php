<?php

declare(strict_types=1);

namespace Tests\Engine;

use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\KeepsMigratedDatabase;

/**
 * A database made from the migrations that stand here is used as it is: only its mark is read.
 */
#[TestSubject(KeepsMigratedDatabase::class)]
final class KeepsMigratedDatabaseTest extends EngineTestCase
{
    public function test_a_database_of_these_migrations_is_not_made_again(): void
    {
        DB::enableQueryLog();

        $this->migrateDatabases();

        $this->assertCount(1, DB::getQueryLog());
    }
}
