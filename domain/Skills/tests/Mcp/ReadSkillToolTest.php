<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Mcp;

use App\Engine\Publishing\AgentFileInstaller;
use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Commands\UpdateSkill\UpdateSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Data\UpdateSkillData;
use Domain\Skills\Mcp\Tools\ReadSkillTool;
use Domain\Skills\SkillsApi;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

#[ToolTest(ReadSkillTool::class)]
final class ReadSkillToolTest extends EngineTestCase
{
    private const string BODY = '# Messages';

    private const string NEWER_BODY = '# Newer messages';

    public function test_opening_records_the_reader_and_gives_the_body(): void
    {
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

        JournalServer::tool(ReadSkillTool::class, ['skill' => $skill->id])->assertHasNoErrors()->assertSee(self::BODY);

        $this->assertDatabaseHas('skill_readers', [
            'skill_id' => $skill->id,
            'actor_id' => $actor->actorId(),
        ]);
    }

    public function test_an_agent_reads_the_body_of_the_version_it_has_in_use(): void
    {
        $root = sys_get_temp_dir().'/publishing-'.Str::random(8);

        config(['journal.publishing.root' => $root]);

        $actor = $this->actor();
        $skills = $this->domain(SkillsApi::class);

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
