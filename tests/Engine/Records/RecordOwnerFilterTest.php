<?php

declare(strict_types=1);

namespace Tests\Engine\Records;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ListedByOwner;
use App\Engine\Records\Commands\ShareRecord\ShareRecordCommand;
use App\Engine\Records\Dto\Audience;
use App\Engine\Records\Enums\Whose;
use App\Engine\Records\RecordOwnerFilter;
use App\Engine\Reflection\Reflector;
use App\Mcp\IndexTool;
use App\Mcp\JournalServer;
use App\Mcp\Tools\EndRecordShareTool;
use App\Mcp\Tools\SearchTool;
use App\Mcp\Tools\ShareRecordTool;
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
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Tasks\Mcp\Tools\IndexTasksTool;
use Domain\Tasks\Models\Task;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\Tests;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[Tests(RecordOwnerFilter::class)]
#[ToolTest(ShareRecordTool::class)]
#[ToolTest(EndRecordShareTool::class)]
final class RecordOwnerFilterTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsAssignments;

    private const string PROJECT = '01JPROJECTAAAAAAAAAAAAAAAA';

    /**
     * Who writes a document about sockets in these tests.
     */
    private const array WRITERS = ['by the user', 'by the parent', 'by the child', 'by a stranger'];

    /**
     * Whose documents the agent in the middle finds by itself.
     */
    private const array FOUND = ['by the user', 'by the parent', 'by the child'];

    /**
     * @param  Whose  $whose
     * @param  list<string>  $found
     */
    #[TestWith([Whose::Own, self::FOUND])]
    #[TestWith([Whose::StartedAgents, ['by the child']])]
    #[TestWith([Whose::Others, ['by the user', 'by a stranger']])]
    #[TestWith([Whose::All, self::WRITERS])]
    public function test_a_list_and_the_search_give_an_agent_the_records_of_those_it_looks_for(
        Whose $whose,
        array $found,
    ): void {
        $parent = $this->writeDocuments();

        $this->assertFound($parent, IndexDocumentsTool::class, ['whose' => $whose->value], $found);
        $this->assertFound($parent, SearchTool::class, ['whose' => $whose->value, 'words' => 'socket'], $found);
    }

    public function test_an_agent_that_names_nobody_finds_its_own(): void
    {
        $parent = $this->writeDocuments();

        $this->assertFound($parent, IndexDocumentsTool::class, [], self::FOUND);
        $this->assertFound($parent, SearchTool::class, ['words' => 'socket'], self::FOUND);
    }

    public function test_a_record_named_by_its_number_or_id_is_found_whoever_wrote_it(): void
    {
        $parent = $this->writeDocuments();
        $document = Document::query()->where('title', 'Socket by a stranger')->sole();
        $inside = ['words' => 'socket', 'record' => "document:{$document->id}"];

        $this->assertFound($parent, IndexDocumentsTool::class, ['number' => $document->number], ['by a stranger']);
        $this->assertFound($parent, SearchTool::class, $inside, ['by a stranger']);
    }

    public function test_what_an_agent_shares_is_found_by_the_other_one_until_the_share_ends(): void
    {
        $parent = $this->writeDocuments();
        $document = Document::query()->where('title', 'Socket by a stranger')->sole();
        $given = ['record' => "document:{$document->id}", 'with' => $parent->actorId()];
        $stranger = $this->app->make(ActorResolver::class)->actorOf($document->actor_id);

        $share = static fn () => JournalServer::tool(ShareRecordTool::class, $given);
        $end = static fn () => JournalServer::tool(EndRecordShareTool::class, $given);

        $this->asActor($parent, $share)->assertHasErrors();
        $this->asActor($stranger, $share)->assertHasNoErrors();
        $this->assertFound($parent, IndexDocumentsTool::class, [], self::WRITERS);

        $this->asActor($stranger, $end)->assertHasNoErrors();
        $this->assertFound($parent, IndexDocumentsTool::class, [], self::FOUND);
    }

    public function test_what_is_shared_with_a_project_is_found_by_every_agent_that_works_in_it(): void
    {
        $parent = $this->writeDocuments();
        $document = Document::query()->where('title', 'Socket by a stranger')->sole();
        $stranger = $this->app->make(ActorResolver::class)->actorOf($document->actor_id);
        $share = new ShareRecordCommand("document:{$document->id}", Audience::ofProject(self::PROJECT));

        $this->asActor($stranger, fn () => $this->dispatch($share));
        $this->assertFound($parent, SearchTool::class, ['words' => 'socket'], self::FOUND);

        $this->workInProject();
        $this->assertFound($parent, SearchTool::class, ['words' => 'socket'], self::WRITERS);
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
        $this->assertArrayHasKey('whose', $this->app->make($tool)->toArray()['inputSchema']['properties']);
    }

    /**
     * Has a user, an agent, its child agent and an agent of another chat each write a document; gives the first agent.
     */
    private function writeDocuments(): Actor
    {
        $user = $this->actor();
        [$parent, $child] = $this->assignedFamily();
        $writers = array_combine(self::WRITERS, [$user, $parent, $child, $this->agentActor()]);

        foreach ($writers as $words => $writer) {
            $data = CreateDocumentData::new(title: "Socket {$words}", body: 'It drops.');

            $this->asActor($writer, fn () => $this->dispatch(new CreateDocumentCommand($data)));
        }

        return $parent;
    }

    /**
     * Lets every agent work in the project.
     */
    private function workInProject(): void
    {
        $working = $this->createStub(WorkingProjectReader::class);

        $working->method('projectOf')->willReturn(new Some(self::PROJECT));

        $this->app->instance(WorkingProjectReader::class, $working);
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
