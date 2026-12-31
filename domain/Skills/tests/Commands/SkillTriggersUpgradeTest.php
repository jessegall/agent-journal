<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Commands;

use Domain\Skills\Commands\DeleteSkill\DeleteSkillCommand;
use Domain\Skills\Models\Skill;
use Domain\Skills\Shipping\ShippedSkillWriter;
use Domain\Skills\Tests\Support\ShipsSkills;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Skills/database/migrations/2027_03_13_100000_add_triggers_to_skills.php')]
final class SkillTriggersUpgradeTest extends EngineTestCase
{
    use ShipsSkills;

    public function test_an_upgrade_adds_empty_conditions_and_keeps_what_a_user_chose(): void
    {
        $this->actingOwner();

        $this->app->make(ShippedSkillWriter::class)->write();

        $kept = $this->ship('Read the map first.', isRequired: true);
        $removed = Skill::query()->shippedAs('transcripts')->sole();

        $this->rewrite($kept, 'Mine.');

        $this->dispatch(new DeleteSkillCommand($removed->id));

        Schema::table('skills', static fn (Blueprint $table) => $table->dropColumn(['triggers', 'trigger_version']));

        (require base_path('domain/Skills/database/migrations/2027_03_13_100000_add_triggers_to_skills.php'))->up();

        $skill = Skill::query()->findOrFail($kept->id);

        $this->assertSame('Mine.', $skill->body);
        $this->assertTrue($skill->is_required);
        $this->assertSame([], $skill->triggers);
        $this->assertSame(1, $skill->trigger_version);
        $this->assertTrue(Skill::query()->withRemoved()->findOrFail($removed->id)->isRemoved());
    }
}
