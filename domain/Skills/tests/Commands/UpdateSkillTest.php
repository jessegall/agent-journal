<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Commands\UpdateSkill\UpdateSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Data\UpdateSkillData;
use Domain\Skills\Events\SkillUpdated;
use Domain\Skills\Models\Skill;
use Domain\Skills\Resources\SkillResource;

#[CommandTest(UpdateSkillCommand::class)]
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

    public function test_a_new_text_records_its_digest_and_the_actor_who_wrote_it(): void
    {
        $skill = $this->skill();
        $agent = $this->newActor();
        $before = Skill::query()->findOrFail($skill->id)->text_digest;

        $this->asActor(
            $agent,
            fn () => $this->dispatch(new UpdateSkillCommand($skill->id, new UpdateSkillData(body: self::REVISED_BODY))),
        );

        $changed = Skill::query()->findOrFail($skill->id);

        $this->assertNotSame($before, $changed->text_digest);
        $this->assertSame($agent->actorId(), $changed->text_actor_id->get());
    }

    public function test_the_same_text_keeps_who_wrote_it(): void
    {
        $skill = $this->skill();
        $writer = Skill::query()->findOrFail($skill->id)->text_actor_id->get();

        $this->asActor(
            $this->newActor(),
            fn () => $this->dispatch(new UpdateSkillCommand($skill->id, new UpdateSkillData(body: self::BODY))),
        );

        $this->assertSame($writer, Skill::query()->findOrFail($skill->id)->text_actor_id->get());
    }

    private function skill(): SkillResource
    {
        $this->actor();

        return $this->dispatch(
            new CreateSkillCommand(
                CreateSkillData::new(
                    name: 'Messages',
                    description: 'Read before answering messages.',
                    body: self::BODY,
                ),
            ),
        );
    }
}
