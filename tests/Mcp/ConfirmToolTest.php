<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Engine\Drivers\Attributes\ToolUse;
use App\Engine\Drivers\Contracts\ToolIndex;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Options\Some;
use App\Mcp\Contracts\Confirmable;
use App\Mcp\IndexTool;
use App\Mcp\JournalServer;
use App\Mcp\Tools\ConfirmTool;
use Domain\Core\Agents\Mcp\Tools\DeleteAgentWorkTool;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Notes\Mcp\Tools\CreateNoteTool;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ConfirmTool::class)]
final class ConfirmToolTest extends EngineTestCase
{
    use SeedsAssignments;
    use SeedsProfiles;

    private const string ANSWER = 'The trial is over, delete it all.';

    public function test_a_tool_that_asks_changes_nothing_until_the_answer_goes_on_with_its_id_once(): void
    {
        [$parent, $child] = $this->familyWithANote();

        $id = $this->askToDeleteWorkOf($parent, $child);

        $this->assertDatabaseCount('notes', 1);

        $confirmation = [
            'id' => $id,
            'answer' => self::ANSWER,
        ];

        $this->asActor($parent, static fn () => JournalServer::tool(ConfirmTool::class, $confirmation)
            ->assertHasNoErrors()
            ->assertSee('"note":1'));

        $this->assertDatabaseCount('notes', 0);

        $this->asActor($parent, static fn () => JournalServer::tool(ConfirmTool::class, $confirmation)
            ->assertHasErrors([__('core.mcp.confirmation.gone')]));
    }

    public function test_another_agent_an_old_id_and_an_answer_of_no_length_are_refused(): void
    {
        [$parent, $child] = $this->familyWithANote();

        $id = $this->askToDeleteWorkOf($parent, $child);
        $confirmation = [
            'id' => $id,
            'answer' => self::ANSWER,
        ];
        $empty = [
            'id' => $id,
            'answer' => '          ',
        ];

        $this->asActor($child, static fn () => JournalServer::tool(ConfirmTool::class, $confirmation)
            ->assertHasErrors([__('core.mcp.confirmation.gone')]));

        $this->asActor($parent, static fn () => JournalServer::tool(ConfirmTool::class, $empty)
            ->assertHasErrors());

        $this->travel(61)->minutes();

        $this->asActor($parent, static fn () => JournalServer::tool(ConfirmTool::class, $confirmation)
            ->assertHasErrors([__('core.mcp.confirmation.gone')]));

        $this->assertDatabaseCount('notes', 1);
    }

    public function test_an_agent_whose_profile_lost_the_tool_meanwhile_is_refused(): void
    {
        [$parent, $child] = $this->familyWithANote();

        $this->sessionStartOf($parent);

        $id = $this->askToDeleteWorkOf($parent, $child);
        $profile = $this->profile(['access' => ['journalTools' => ['notes_index']]]);

        $this->dispatch(new AddProfileAgentCommand($profile->id, $parent->actorId));

        $confirmation = [
            'id' => $id,
            'answer' => self::ANSWER,
        ];

        $this->asActor($parent, static fn () => JournalServer::tool(ConfirmTool::class, $confirmation)
            ->assertHasErrors());

        $this->assertDatabaseCount('notes', 1);
    }

    public function test_reading_searching_and_messages_never_ask_first(): void
    {
        $index = $this->app->make(ToolIndex::class);
        $asking = [];

        foreach ($index->classes() as $class) {
            if (! is_a($class, Confirmable::class, true)) {
                continue;
            }

            $name = $this->app->make($class)->name();
            $reads = is_a($class, IndexTool::class, true)
                || ToolUse::of($class)->filter(static fn (ToolType $type): bool => $type === ToolType::Read)->isDefined();

            $asking[$name] = $reads || preg_match('/^(search|messages_.*|.*_(read|index|overview))$/', $name) === 1;
        }

        $this->assertArrayHasKey('agents_delete_work', $asking);
        $this->assertSame([], array_keys(array_filter($asking)));
    }

    public function test_the_description_of_a_tool_that_may_ask_says_so(): void
    {
        $described = $this->app->make(DeleteAgentWorkTool::class)->description();

        $this->assertStringEndsWith(__('core.mcp.confirmation.may_ask'), $described);
    }

    /**
     * A parent and its child agent, which made a note.
     *
     * @return array{AgentResource, AgentResource}
     */
    private function familyWithANote(): array
    {
        Queue::fake();

        [$parent, $child] = $this->assignedFamily();
        $note = [
            'title' => 'Address',
            'text' => 'On the third floor.',
            'project' => 'none',
        ];

        $this->asActor($child, static fn () => JournalServer::tool(CreateNoteTool::class, $note)->assertHasNoErrors());

        return [$parent, $child];
    }

    /**
     * Has the parent ask to delete the work of the child, and gives the id of the question.
     */
    private function askToDeleteWorkOf(AgentResource $parent, AgentResource $child): string
    {
        $id = (string) Str::freezeUlids();
        $arguments = ['agents' => [$child->id]];

        $this->asActor($parent, static fn () => JournalServer::tool(DeleteAgentWorkTool::class, $arguments)
            ->assertHasNoErrors()
            ->assertSee(['"question":', "\"confirm\":\"{$id}\""]));

        Str::createUlidsNormally();

        return $id;
    }
}
