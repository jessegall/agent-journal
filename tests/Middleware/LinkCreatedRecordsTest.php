<?php

declare(strict_types=1);

namespace Tests\Middleware;

use App\Bus\CommandCall;
use App\Bus\Middleware\LinkCreatedRecords;
use App\Projects\Dtos\ProjectOwner;
use App\Records\Models\Link;
use Domain\Tasks\Models\Task;
use Tests\Fixtures\Modules\DispatchFixture\Commands\ReadDispatchResult\ReadDispatchResultCommand;
use Tests\Fixtures\Modules\DispatchFixture\Commands\RunChildDispatch\RunChildDispatchCommand;
use Tests\Support\Bus\UsesRecordWrites;
use Tests\Support\Entries\Attributes\TestsMiddleware;
use Tests\TestCase;

#[TestsMiddleware(LinkCreatedRecords::class)]
final class LinkCreatedRecordsTest extends TestCase
{
    use UsesRecordWrites;

    public function test_it_links_each_pair_of_records_created_in_one_command(): void
    {
        $this->journal->owner();
        $owner = ProjectOwner::ofProject($this->journal->createProject('Work')->id);

        $this->writeInsideCommand(function () use ($owner): void {
            $first = $this->createTask('First', $owner);
            $second = $this->createTask('Second', $owner);
            $this->createTask('Third', $owner);
            Link::createForModels($second, $first);
        });

        $this->journal->asOwner(new ReadDispatchResultCommand('work'));

        $this->assertDatabaseCount('tasks', 3);
        $this->assertDatabaseCount('links', 3);
    }

    public function test_it_links_a_child_commands_record_to_its_parents_record_once(): void
    {
        $this->journal->owner();
        $owner = ProjectOwner::ofProject($this->journal->createProject('Work')->id);
        $created = [];

        $this->writeInsideCommand(function (CommandCall $call) use ($owner, &$created): void {
            $created[] = $this->createTask($call->command() instanceof RunChildDispatchCommand ? 'Parent' : 'Child', $owner);
        });

        $this->journal->asOwner(new RunChildDispatchCommand('work'));

        $this->assertDatabaseHas('links', [
            'source_type' => Task::linkType(),
            'source_id' => $created[0]->id,
            'target_type' => Task::linkType(),
            'target_id' => $created[1]->id,
        ]);
        $this->assertDatabaseCount('links', 1);
    }

    public function test_it_skips_an_updated_record_and_records_in_different_projects(): void
    {
        $this->journal->owner();
        $shop = ProjectOwner::ofProject($this->journal->createProject('Shop')->id);
        $studio = ProjectOwner::ofProject($this->journal->createProject('Studio')->id);
        $original = $this->createTask('Original', $shop);

        $this->writeInsideCommand(function () use ($original, $shop, $studio): void {
            $original->describe('Revised', '');
            $this->createTask('Shop', $shop);
            $this->createTask('Studio', $studio);
        });

        $this->journal->asOwner(new ReadDispatchResultCommand('work'));

        $this->assertDatabaseHas('tasks', ['id' => $original->id, 'title' => 'Revised']);
        $this->assertDatabaseCount('tasks', 3);
        $this->assertDatabaseCount('links', 0);
    }
}
