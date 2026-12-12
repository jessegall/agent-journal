<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Skills\Commands\UpdateSkill\UpdateSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Data\UpdateSkillData;
use Domain\Skills\Events\SkillUpdated;
use Domain\Skills\Resources\SkillResource;
use Domain\Skills\SkillsStore;

#[Tests(UpdateSkillCommand::class)]
final class UpdateSkillTest extends EngineTestCase
{
    private const string BODY = '# Messages';

    private const string REVISED_BODY = '# Messages, revised';

    public function test_the_segments_given_change(): void
    {
        $skill = $this->skill();
        $this->recordEvents();

        $updated = $this->dispatch(new UpdateSkillCommand($skill->id, new UpdateSkillData(body: self::REVISED_BODY)));

        $this->assertSame(self::REVISED_BODY, $updated->body);
        $this->assertRaised(SkillUpdated::class);
    }

    private function skill(): SkillResource
    {
        $this->actor();

        return $this->domain(SkillsStore::class)->create(CreateSkillData::from([
            'name' => 'Messages',
            'description' => 'Read before answering messages.',
            'body' => self::BODY,
        ]));
    }
}
