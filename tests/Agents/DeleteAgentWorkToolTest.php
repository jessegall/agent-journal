<?php

declare(strict_types=1);

namespace Tests\Agents;

use App\Mcp\JournalServer;
use App\Mcp\Tools\ConfirmTool;
use Domain\Core\Agents\Mcp\Tools\DeleteAgentWorkTool;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Documents\Mcp\Tools\CreateDocumentTool;
use Domain\Notes\Mcp\Tools\CreateNoteTool;
use Domain\Tasks\Mcp\Tools\CreateTaskTool;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteAgentWorkTool::class)]
final class DeleteAgentWorkToolTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_what_a_child_made_is_counted_in_a_question_and_deleted_once_that_is_answered(): void
    {
        Queue::fake();

        [$parent, $child] = $this->assignedFamily();

        foreach ([$parent, $child] as $maker) {
            $this->asActor($maker, self::makeSomething(...));
        }

        $arguments = ['agents' => [$child->id]];
        $id = (string) Str::freezeUlids();

        $this->asActor($parent, static fn () => JournalServer::tool(DeleteAgentWorkTool::class, $arguments)
            ->assertHasNoErrors()
            ->assertSee(['task: 1', 'note: 1', 'document: 1']));

        Str::createUlidsNormally();

        $this->assertDatabaseCount('notes', 2);

        $confirmation = [
            'id' => $id,
            'answer' => 'The trial is over, delete it all.',
        ];

        $this->asActor($parent, static fn () => JournalServer::tool(ConfirmTool::class, $confirmation)
            ->assertHasNoErrors()
            ->assertSee(['"task":1', '"note":1', '"document":1']));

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

        $arguments = ['agents' => [$parent->id]];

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
