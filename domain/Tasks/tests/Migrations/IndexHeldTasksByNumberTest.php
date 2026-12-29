<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Migrations;

use Domain\Tasks\Models\Task;
use Domain\Tasks\Tests\Support\SeedsTasks;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Tasks/database/migrations/2027_03_01_110000_index_held_tasks_by_number.php')]
final class IndexHeldTasksByNumberTest extends EngineTestCase
{
    use SeedsTasks;

    public function test_the_index_can_be_added_to_a_database_that_already_has_tasks(): void
    {
        $columns = ['holder_actor_id', 'number'];
        $this->assertTrue(Schema::hasIndex('tasks', $columns));
        $file = 'domain/Tasks/database/migrations/2027_03_01_110000_index_held_tasks_by_number.php';
        $migration = require base_path($file);
        $migration->down();

        $existing = $this->task();

        $this->assertFalse(Schema::hasIndex('tasks', $columns));
        $migration->up();

        $this->assertTrue(Schema::hasIndex('tasks', $columns));
        $this->assertSame($existing->number, Task::query()->findOrFail($existing->id)->number);
    }
}
