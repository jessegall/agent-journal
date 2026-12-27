<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Mcp\JournalServer;
use App\Mcp\Tools\EndRecordShareTool;
use App\Mcp\Tools\ShareRecordTool;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Mcp\Tools\IndexDocumentsTool;
use Domain\Documents\Models\Document;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(EndRecordShareTool::class)]
final class EndRecordShareToolTest extends EngineTestCase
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
