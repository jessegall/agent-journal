<?php

declare(strict_types=1);

namespace Tests\Engine\Records;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Records\Attributes\ListedByOwner;
use App\Engine\Records\Enums\Whose;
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
use Domain\Tasks\Mcp\Tools\IndexTasksTool;
use Domain\Tasks\Models\Task;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(RecordOwnerFilter::class)]
final class RecordOwnerFilterTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsAssignments;

    /**
     * Who writes a document about sockets in these tests.
     */
    private const array WRITERS = ['by the user', 'by the parent', 'by the child', 'by a stranger'];

    /**
     * @param  Whose  $whose
     * @param  list<string>  $found
     */
    #[TestWith([Whose::Own, ['by the user', 'by the parent', 'by the child']])]
    #[TestWith([Whose::Subagents, ['by the child']])]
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
        $found = ['by the user', 'by the parent', 'by the child'];

        $this->assertFound($parent, IndexDocumentsTool::class, [], $found);
        $this->assertFound($parent, SearchTool::class, ['words' => 'socket'], $found);
    }

    public function test_a_record_named_by_its_number_or_id_is_found_whoever_wrote_it(): void
    {
        $parent = $this->writeDocuments();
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
        $this->assertArrayHasKey('whose', $this->app->make($tool)->toArray()['inputSchema']['properties']);
    }

    /**
     * Has a user, an agent, its subagent and an agent of another chat each write a document; gives the first agent.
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
