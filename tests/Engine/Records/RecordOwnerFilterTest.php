<?php

declare(strict_types=1);

namespace Tests\Engine\Records;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Records\Attributes\ListedByOwner;
use App\Engine\Records\Commands\ShareRecord\ShareRecordCommand;
use App\Engine\Records\Dto\Audience;
use App\Engine\Records\Enums\OwnerGroup;
use App\Engine\Records\RecordOwnerFilter;
use App\Engine\Reflection\Reflector;
use App\Mcp\IndexTool;
use App\Mcp\JournalServer;
use App\Mcp\Tools\SearchTool;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Mcp\Tools\IndexDocumentsTool;
use Domain\Documents\Models\Document;
use Domain\Notes\Mcp\Tools\IndexNotesTool;
use Domain\Notes\Models\Note;
use Domain\Plans\Mcp\Tools\IndexPlansTool;
use Domain\Plans\Models\Plan;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Mcp\Tools\IndexTasksTool;
use Domain\Tasks\Models\Task;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RecordOwnerFilter::class)]
final class RecordOwnerFilterTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsAssignments;

    /**
     * Who writes a document about sockets in these tests.
     */
    private const array WRITERS = ['by the user', 'by the parent', 'by the child', 'by a stranger'];

    /**
     * Whose documents the agent in the middle finds by itself.
     */
    private const array FOUND = ['by the user', 'by the parent', 'by the child'];

    /**
     * @param  OwnerGroup  $owner
     * @param  list<string>  $found
     */
    #[TestWith([OwnerGroup::Mine, self::FOUND])]
    #[TestWith([OwnerGroup::StartedAgents, ['by the child']])]
    #[TestWith([OwnerGroup::Other, ['by the user', 'by a stranger']])]
    #[TestWith([OwnerGroup::All, self::WRITERS])]
    public function test_a_list_and_the_search_give_an_agent_the_records_of_those_it_looks_for(
        OwnerGroup $owner,
        array $found,
    ): void {
        [$parent] = $this->writeDocuments();

        $this->assertFound($parent, IndexDocumentsTool::class, ['owner' => $owner->value], $found);
        $this->assertFound($parent, SearchTool::class, ['owner' => $owner->value, 'words' => 'socket'], $found);
    }

    public function test_an_agent_finds_what_the_agents_above_it_have_and_what_was_shared_with_them(): void
    {
        [$parent, $child] = $this->writeDocuments();
        $grandchild = $this->childOf($child);
        $document = Document::query()->where('title', 'Socket by a stranger')->sole();

        foreach ([$child, $grandchild] as $agent) {
            $this->assertFound($agent, IndexDocumentsTool::class, ['owner' => OwnerGroup::Mine->value], self::FOUND);
            $this->assertFound($agent, SearchTool::class, ['words' => 'socket'], self::FOUND);
        }

        $audience = Audience::ofActor($parent->actorId());

        $this->dispatch(new ShareRecordCommand("document:{$document->id}", $audience));

        $this->assertFound($grandchild, IndexDocumentsTool::class, [], self::WRITERS);
    }

    public function test_an_agent_finds_nothing_of_another_child_of_the_same_agent(): void
    {
        [$parent] = $this->writeDocuments();

        $found = ['by the user', 'by the parent'];

        $this->assertFound($this->childOf($parent), IndexDocumentsTool::class, [], $found);
    }

    public function test_tasks_are_not_passed_down(): void
    {
        $this->actor();

        [$parent, $child] = $this->assignedFamily();
        $command = new CreateTaskCommand(CreateTaskData::new(title: 'Of the parent', brief: 'Do it.'));

        $this->asActor($parent, fn () => $this->dispatch($command));

        $this->asActor($child, static fn () => JournalServer::tool(IndexTasksTool::class, []))
            ->assertHasNoErrors()
            ->assertDontSee('Of the parent');
    }

    public function test_an_agent_that_names_nobody_finds_its_own(): void
    {
        [$parent] = $this->writeDocuments();

        $this->assertFound($parent, IndexDocumentsTool::class, [], self::FOUND);
        $this->assertFound($parent, SearchTool::class, ['words' => 'socket'], self::FOUND);
    }

    public function test_a_record_named_by_its_number_or_id_is_found_whoever_wrote_it(): void
    {
        [$parent] = $this->writeDocuments();
        $document = Document::query()->where('title', 'Socket by a stranger')->sole();
        $inside = ['words' => 'socket', 'record' => "document:{$document->id}"];

        $this->assertFound($parent, IndexDocumentsTool::class, ['number' => $document->number], ['by a stranger']);
        $this->assertFound($parent, SearchTool::class, $inside, ['by a stranger']);
    }

    /**
     * @param  class-string<IndexTool>  $tool
     * @param  class-string  $model
     */
    #[TestWith([IndexDocumentsTool::class, Document::class])]
    #[TestWith([IndexNotesTool::class, Note::class])]
    #[TestWith([IndexPlansTool::class, Plan::class])]
    #[TestWith([IndexTasksTool::class, Task::class])]
    public function test_every_list_of_records_with_an_owner_takes_whose_they_are(string $tool, string $model): void
    {
        $this->assertTrue(Reflector::of($model)->hasAttribute(ListedByOwner::class));
        $this->assertArrayHasKey('owner', $this->app->make($tool)->toArray()['inputSchema']['properties']);
    }

    /**
     * Has a user, an agent, its child agent and an agent of another chat each write a document; gives the first two
     * agents.
     *
     * @return array{AgentResource, AgentResource}
     */
    private function writeDocuments(): array
    {
        $user = $this->actor();
        [$parent, $child] = $this->assignedFamily();
        $writers = array_combine(self::WRITERS, [$user, $parent, $child, $this->agentActor()]);

        foreach ($writers as $words => $writer) {
            $data = CreateDocumentData::new(title: "Socket {$words}", body: 'It drops.');

            $this->asActor($writer, fn () => $this->dispatch(new CreateDocumentCommand($data)));
        }

        return [$parent, $child];
    }

    /**
     * Refuses an answer that names other documents than these.
     *
     * @param  Actor  $agent
     * @param  class-string  $tool
     * @param  array<string, mixed>  $arguments
     * @param  list<string>  $found
     */
    private function assertFound(Actor $agent, string $tool, array $arguments, array $found): void
    {
        $this->asActor($agent, static fn () => JournalServer::tool($tool, $arguments))
            ->assertHasNoErrors()
            ->assertSee($found)
            ->assertDontSee(array_values(array_diff(self::WRITERS, $found)));
    }
}
