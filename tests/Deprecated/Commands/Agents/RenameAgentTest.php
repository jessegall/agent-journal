<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Agents;

use App\Agents\Commands\RenameAgent\RenameAgentCommand;
use App\Agents\Events\AgentRenamed;
use App\Http\Dtos\ListSubject;
use App\Http\Enums\PageData;
use App\Projects\Commands\GiveProjectToAgent\GiveProjectToAgentCommand;
use App\Projects\Enums\WorkspaceMode;
use App\Resolvers\Agents\AgentResolver;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

#[TestsCommand(RenameAgentCommand::class)]
final class RenameAgentTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_it_changes_the_agent_name_and_keeps_its_identity(): void
    {
        $agent = $this->journal->owner()->createAgent('Agent 1');

        $this->journal->asOwner(new RenameAgentCommand($agent->id, 'Writer'));

        $this->assertSame('Writer', AgentResolver::one($agent->id)->resolve()->name);
    }

    public function test_the_rename_refreshes_the_agent_lists_of_its_projects_and_the_projects(): void
    {
        $this->journal->owner()->exportFolders(['orchard' => '/srv/orchard'])->idleAgent('Reader');
        $projectId = $this->journal->readyFolder('orchard', 'Orchard')->project_id;
        $reader = $this->journal->agentCalled('Reader');
        $this->journal->asOwner(new GiveProjectToAgentCommand($projectId, $reader->id, WorkspaceMode::Direct));

        $this->journal->observeEvents(AgentRenamed::class)
            ->asOwner(new RenameAgentCommand($reader->id, 'Writer'));

        $expected = [
            PageData::AgentsList->eventName(),
            PageData::Projects->eventName(),
            PageData::AgentsList->eventNameFor($projectId),
        ];
        $this->journal->assertEvent(
            AgentRenamed::class,
            fn (AgentRenamed $renamed) => self::eventNamesOf($renamed->listSubjects()) === $expected,
        );
    }

    /**
     * @param  iterable<ListSubject>  $subjects
     * @return list<string>
     */
    private static function eventNamesOf(iterable $subjects): array
    {
        $names = [];

        foreach ($subjects as $subject) {
            $names[] = $subject->eventName();
        }

        return $names;
    }
}
