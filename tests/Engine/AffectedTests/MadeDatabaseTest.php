<?php

declare(strict_types=1);

namespace Tests\Engine\AffectedTests;

use Illuminate\Support\Facades\DB;
use Tests\Support\AffectedTests\MadeDatabase;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * A database made anew from the same migrations is found, and one whose migrations changed is no fault.
 */
#[TestSubject(MadeDatabase::class)]
final class MadeDatabaseTest extends EngineTestCase
{
    public function test_a_database_that_stays_was_not_made_again(): void
    {
        $before = $this->database();

        $this->assertNotSame('', $before->migrations);
        $this->assertFalse($this->database()->isMadeAgainSince($before));
    }

    public function test_a_table_of_migrations_made_anew_is_found(): void
    {
        $before = $this->database();

        DB::statement('drop table migrations');
        DB::statement('create table migrations (id int)');

        $this->assertTrue($this->database()->isMadeAgainSince($before));
    }

    public function test_other_migrations_may_make_it_anew(): void
    {
        $before = new MadeDatabase('other migrations', 1);

        $this->assertFalse($this->database()->isMadeAgainSince($before));
        $this->assertFalse($this->database()->isMadeAgainSince(new MadeDatabase('', 0)));
    }

    private function database(): MadeDatabase
    {
        return MadeDatabase::on(DB::connection()->getPdo());
    }
}
