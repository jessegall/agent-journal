<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Options\Some;
use App\Engine\Records\Commands\ShareRecord\ShareRecordCommand;
use App\Engine\Records\Dto\Audience;
use App\Mcp\JournalServer;
use App\Mcp\Tools\SearchTool;
use App\Mcp\Tools\ShareRecordTool;
use Domain\Artifacts\Mcp\Tools\ReadArtifactTool;
use Domain\Artifacts\Tests\Support\PublishesArtifacts;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Models\Document;
use Domain\Projects\Contracts\WorkingProjectReader;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShareRecordTool::class)]
final class ShareRecordToolTest extends EngineTestCase
{
    use PublishesArtifacts;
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

    public function test_the_maker_of_an_artifact_lets_another_agent_read_it(): void
    {
        Storage::fake('artifacts');

        $this->actor();

        $maker = $this->agentActor();
        $checker = $this->agentActor();
        $id = $this->artifactOf($maker)->id;

        $this->publish($maker, $id, 0, [$this->index('home'), ['path' => 'screens/home.html', 'text' => 'Poster']]);

        $read = fn () => JournalServer::tool(ReadArtifactTool::class, ['artifact' => $id]);

        $this->asActor($checker, $read)->assertHasErrors([__('core.policy.unavailable')]);

        $this->asActor($maker, fn () => JournalServer::tool(ShareRecordTool::class, [
            'record' => "artifact:{$id}",
            'with' => $checker->actorId(),
        ]))->assertHasNoErrors();

        $this->asActor($checker, $read)->assertHasNoErrors();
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
        $this->forgetSharedServices();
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
