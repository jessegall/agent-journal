<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Commands;

use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Skills\Commands\UpdateSkill\UpdateSkillCommand;
use Domain\Skills\Commands\WriteShippedSkill\WriteShippedSkillCommand;
use Domain\Skills\Data\ShippedSkillData;
use Domain\Skills\Data\UpdateSkillData;
use Domain\Skills\Events\SkillUpdated;
use Domain\Skills\Models\Skill;
use Domain\Skills\Shipping\ShippedSkillReader;
use Domain\Skills\Tests\Support\SeedsOwnSkills;
use Illuminate\Validation\ValidationException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdateSkillCommand::class)]
final class UpdateSkillTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsOwnSkills;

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

    public function test_a_user_replaces_the_triggers_and_a_list_made_on_an_older_one_is_refused(): void
    {
        $skill = $this->skill();

        $rows = [[
            'key' => 'message.word',
            'words' => ['interview'],
        ]];

        $this->dispatch(new UpdateSkillCommand($skill->id, UpdateSkillData::new(triggers: $rows, triggerVersion: 1)));

        $saved = Skill::query()->findOrFail($skill->id);

        $this->assertSame(2, $saved->trigger_version);
        $this->assertSame(['interview'], $saved->savedTriggers()[0]->condition->words);
        $this->assertTrue($saved->savedTriggers()[0]->onlyFor->isEmpty());

        $this->expectException(ValidationException::class);

        $this->dispatch(new UpdateSkillCommand($skill->id, UpdateSkillData::new(triggers: [], triggerVersion: 1)));
    }

    public function test_a_removed_shipped_trigger_that_is_put_back_keeps_its_mark(): void
    {
        $this->actor();

        $shipped = array_find(
            $this->app->make(ShippedSkillReader::class)->all(),
            static fn (ShippedSkillData $data): bool => $data->triggers !== [],
        );

        $this->dispatch(new WriteShippedSkillCommand($shipped));

        $skill = Skill::query()->shippedAs($shipped->key)->sole();
        $before = $skill->triggers;

        $this->dispatch(new UpdateSkillCommand($skill->id, UpdateSkillData::new(triggers: [], triggerVersion: 1)));
        $this->dispatch(new UpdateSkillCommand($skill->id, UpdateSkillData::new(triggers: $before, triggerVersion: 2)));

        $this->assertTrue($skill->refresh()->savedTriggers()[0]->isBuiltIn);
    }

    public function test_an_agent_replaces_only_its_own_triggers_and_a_user_shares_one(): void
    {
        $skill = $this->skill();
        $agent = $this->agentActor();

        $shared = [
            'key' => 'message.word',
            'words' => ['interview'],
        ];

        $own = [
            'key' => 'command.before',
            'program' => 'ffmpeg',
        ];

        $this->dispatch(new UpdateSkillCommand($skill->id, UpdateSkillData::new(triggers: [$shared])));

        $this->asActor($agent, fn () => $this->dispatch(
            new UpdateSkillCommand($skill->id, UpdateSkillData::new(triggers: [$own])),
        ));

        $rows = Skill::query()->findOrFail($skill->id)->savedTriggers();

        $this->assertSame(['message.word', 'command.before'], [$rows[0]->condition->key, $rows[1]->condition->key]);
        $this->assertSame($agent->actorId(), $rows[1]->onlyFor->get());

        $given = $rows[1]->row;

        unset($given['onlyFor']);

        $this->dispatch(new UpdateSkillCommand($skill->id, UpdateSkillData::new(triggers: [$rows[0]->row, $given])));

        $this->assertTrue(Skill::query()->findOrFail($skill->id)->savedTriggers()[1]->onlyFor->isEmpty());

        $this->asActor($agent, fn () => $this->dispatch(
            new UpdateSkillCommand($skill->id, UpdateSkillData::new(triggers: [])),
        ));

        $this->assertCount(2, Skill::query()->findOrFail($skill->id)->triggers);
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
}
