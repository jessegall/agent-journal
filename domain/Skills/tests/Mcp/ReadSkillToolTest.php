<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Mcp;

use App\Engine\Publishing\AgentFileInstaller;
use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Commands\UpdateSkill\UpdateSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Data\UpdateSkillData;
use Domain\Skills\Events\SkillRead;
use Domain\Skills\Mcp\Tools\ReadSkillTool;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReadSkillTool::class)]
final class ReadSkillToolTest extends EngineTestCase
{
    use SeedsAccounts;

    private const string BODY = '# Messages';

    private const string NEWER_BODY = '# Newer messages';

    public function test_opening_gives_the_body(): void
    {
        $this->actor();

        $skill = $this->dispatch(
            new CreateSkillCommand(
                CreateSkillData::new(
                    name: 'Messages',
                    description: 'Read before answering messages.',
                    body: self::BODY,
                ),
            ),
        );

        JournalServer::tool(ReadSkillTool::class, ['skill' => $skill->id])->assertHasNoErrors()->assertSee(self::BODY);
    }

    public function test_one_call_opens_several_skills_and_each_counts_as_read(): void
    {
        $agent = $this->agentActor();
        $first = $this->dispatch(new CreateSkillCommand(CreateSkillData::new(
            name: 'Messages',
            description: 'Read before answering messages.',
            body: self::BODY,
        )));
        $second = $this->dispatch(new CreateSkillCommand(CreateSkillData::new(
            name: 'Tasks',
            description: 'Read before starting a task.',
            body: '# Tasks',
        )));

        $this->recordEvents();

        $this->asActor($agent, fn () => JournalServer::tool(ReadSkillTool::class, ['skill' => [$first->id, $second->id]]))
            ->assertHasNoErrors()
            ->assertSee([self::BODY, '# Tasks']);

        foreach ([$first, $second] as $skill) {
            $this->assertRaised(
                SkillRead::class,
                static fn (SkillRead $event): bool => $event->skillId === $skill->id && $event->readerId === $agent->actorId(),
            );
        }
    }

    public function test_an_agent_reads_the_body_of_the_version_it_has_in_use(): void
    {
        $root = sys_get_temp_dir().'/publishing-'.Str::random(8);

        config(['journal.publishing.root' => $root]);

        $actor = $this->actor();

        $skill = $this->dispatch(
            new CreateSkillCommand(
                CreateSkillData::new(
                    name: 'Messages',
                    description: 'Read before answering messages.',
                    body: self::BODY,
                ),
            ),
        );

        $this->app->make(AgentFileInstaller::class)->install($actor, 0);

        $this->dispatch(new UpdateSkillCommand($skill->id, UpdateSkillData::new(body: self::NEWER_BODY)));

        $reading = JournalServer::tool(ReadSkillTool::class, ['skill' => $skill->id]);

        File::deleteDirectory($root);

        $reading->assertHasNoErrors()->assertSee(self::BODY)->assertDontSee(self::NEWER_BODY);
    }
}
