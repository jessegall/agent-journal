<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Http\Data\CreationOptionData;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Projects\Models\Project;
use Domain\Projects\Support\ProjectCheckRunner;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProjectCheckRunner::class)]
final class ProjectCheckRunnerTest extends EngineTestCase
{
    use SeedsAgentProjects;
    use SeedsInbox;
    use SeedsLinks;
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

    public function test_only_a_project_on_the_server_can_be_given_to_a_command_read_only(): void
    {
        $this->actor();
        $linked = $this->linkedProject();
        $onServer = $this->readyProject('/projects/atlas');
        $runner = $this->app->make(ProjectCheckRunner::class);

        $this->assertFalse($runner->canRunReadOnly(RecordReference::to(Project::class, $linked->id)));
        $this->assertTrue($runner->canRunReadOnly(RecordReference::to(Project::class, $onServer->id)));
    }

    #[TestWith([1, 2])]
    #[TestWith([0, 1])]
    public function test_a_read_only_check_covers_the_journal_folder_only_where_one_is(int $look, int $covered): void
    {
        $user = $this->actor();
        $project = $this->readyProject('/projects/atlas');
        $this->app->instance(DockerService::class, new SeenDocker());
        $starts = [];
        $containers = $this->createStub(ShortLivedContainerRunner::class);
        $containers->method('probeImage')->willReturnCallback(
            function (ContainerStart $start) use (&$starts, $look): Some {
                $starts[] = $start;

                return new Some(count($starts) === 1 ? $look : 0);
            },
        );
        $this->app->instance(ShortLivedContainerRunner::class, $containers);
        $target = RecordReference::to(Project::class, $project->id);

        $this->domain(ProjectCheckRunner::class)->runReadOnly($user, $target, 'test -f build/done');

        $this->assertCount(2, $starts);
        $this->assertCount($covered, $starts[1]->mounts);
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
