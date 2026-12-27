<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Records\RecordReference;
use App\Http\Data\CreationOptionData;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Projects\Models\Project;
use Domain\Projects\Support\ProjectCheckRunner;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProjectCheckRunner::class)]
final class ProjectCheckRunnerTest extends EngineTestCase
{
    use SeedsAgentProjects;
    use SeedsInbox;
    use SeedsNativeHosts;

    public function test_a_chat_gives_the_project_its_agent_works_in(): void
    {
        $user = $this->actor();
        $working = $this->readyProject('/projects/atlas');

        $agent = $this->agentWithProjects($working);
        $this->mountedRunOf($agent, 'claude');

        $newest = $this->readyProject('/projects/borealis');
        $chat = $this->chatOf($user, $agent);

        $this->assertSame([self::targetOf($working)], $this->ownChoiceIn($chat, $user));
        $this->assertSame([self::targetOf($working), self::targetOf($newest)], $this->choicesIn($chat, $user));
    }

    public function test_a_chat_whose_agent_rests_gives_the_project_it_has_a_copy_of(): void
    {
        $user = $this->actor();
        $project = $this->readyProject('/projects/atlas');
        $chat = $this->chatOf($user, $this->agentWithProjects($project));

        $this->assertSame([self::targetOf($project)], $this->ownChoiceIn($chat, $user));
    }

    public function test_a_chat_without_a_project_gives_none_of_its_own(): void
    {
        $user = $this->actor();
        $project = $this->readyProject('/projects/atlas');
        $chat = $this->chatOf($user, $this->agentOn($this->codexAccount('Agent')));

        $this->assertSame([], $this->ownChoiceIn($chat, $user));
        $this->assertSame([self::targetOf($project)], $this->choicesIn($chat, $user));
    }

    /**
     * The chat of the user with the agent.
     */
    private function chatOf(Actor $user, AgentResource $agent): RecordReference
    {
        return RecordReference::to(Inbox::class, $this->openInbox('Talk', [$user, $agent])->id);
    }

    /**
     * What the chat gives as its own, as the target of a check.
     *
     * @param  RecordReference  $chat
     * @param  Actor  $user
     * @return list<string>
     */
    private function ownChoiceIn(RecordReference $chat, Actor $user): array
    {
        return self::targetsOf([...$this->app->make(ProjectCheckRunner::class)->ownChoice($user, $chat)]);
    }

    /**
     * Everything the user may choose in the chat, as the target of a check.
     *
     * @param  RecordReference  $chat
     * @param  Actor  $user
     * @return list<string>
     */
    private function choicesIn(RecordReference $chat, Actor $user): array
    {
        return self::targetsOf($this->app->make(ProjectCheckRunner::class)->choices($user, $chat));
    }

    /**
     * @param  list<CreationOptionData>  $choices
     * @return list<string>
     */
    private static function targetsOf(array $choices): array
    {
        return array_column($choices, 'value');
    }

    private static function targetOf(Project $project): string
    {
        return RecordReference::to(Project::class, $project->id)->toText();
    }
}
