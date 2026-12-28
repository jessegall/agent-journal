<?php

declare(strict_types=1);

namespace Tests\Agents;

use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Agents\Mcp\Tools\DeleteAgentWorkTool;
use Domain\Documents\Mcp\Tools\CreateDocumentTool;
use Domain\Notes\Mcp\Tools\CreateNoteTool;
use Domain\Tasks\Mcp\Tools\CreateTaskTool;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteAgentWorkTool::class)]
final class DeleteAgentWorkToolTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_what_a_child_made_is_counted_first_and_deleted_once_that_is_confirmed(): void
    {
        Queue::fake();

        [$parent, $child] = $this->assignedFamily();

        foreach ([$parent, $child] as $maker) {
            $this->asActor($maker, self::makeSomething(...));
        }

        $arguments = ['agents' => [$child->id]];

        $this->asActor($parent, static fn () => JournalServer::tool(DeleteAgentWorkTool::class, $arguments)
            ->assertHasNoErrors()
            ->assertSee(['"isDeleted":false', '"task":1', '"note":1', '"document":1']));

        $this->assertDatabaseCount('notes', 2);

        $confirmed = [...$arguments, 'isConfirmed' => true];

        $this->asActor($parent, static fn () => JournalServer::tool(DeleteAgentWorkTool::class, $confirmed)
            ->assertHasNoErrors()
            ->assertSee('"isDeleted":true'));

        foreach (['notes', 'documents', 'tasks'] as $table) {
            $this->assertDatabaseCount($table, 1);
            $this->assertDatabaseHas($table, ['actor_id' => $parent->actorId]);
        }
    }

    public function test_an_agent_never_deletes_the_work_of_one_that_stands_above_it(): void
    {
        Queue::fake();

        [$parent, $child] = $this->assignedFamily();

        $this->asActor($parent, self::makeSomething(...));

        $arguments = ['agents' => [$parent->id], 'isConfirmed' => true];

        $this->asActor($child, static fn () => JournalServer::tool(DeleteAgentWorkTool::class, $arguments)
            ->assertHasErrors());

        $this->assertDatabaseCount('notes', 1);
    }

    private static function makeSomething(): void
    {
        JournalServer::tool(CreateNoteTool::class, ['title' => 'Address', 'text' => 'On the third floor.', 'project' => 'none'])
            ->assertHasNoErrors();

        JournalServer::tool(CreateTaskTool::class, ['title' => 'Read the routes', 'brief' => 'All of them.'])
            ->assertHasNoErrors();

        JournalServer::tool(CreateDocumentTool::class, ['title' => 'Routes', 'abstract' => 'What they do.', 'body' => 'Much.'])
            ->assertHasNoErrors();
    }
}
