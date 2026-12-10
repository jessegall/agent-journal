<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Mcp;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Mcp\Tools\ReadSkillTool;
use Domain\Skills\SkillsStore;

#[Tests(ReadSkillTool::class)]
final class ReadSkillToolTest extends EngineTestCase
{
    public function test_opening_records_the_reader_and_gives_the_body(): void
    {
        $actor = $this->actor();
        $skill = $this->domain(SkillsStore::class)->create($actor, new CreateSkillData('Messages', 'Read before answering messages.', '# Messages'));

        JournalServer::tool(ReadSkillTool::class, ['skill' => $skill->id])->assertHasNoErrors()->assertSee('# Messages');

        $this->assertDatabaseHas('skill_readers', ['skill_id' => $skill->id, 'actor_id' => $actor->getKey()]);
    }
}
