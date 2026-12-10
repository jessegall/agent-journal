<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Machinery;

use App\Deprecated\Skills\Contracts\SkillCatalogue;
use Domain\Chat\Enums\ActivityMarkType;
use Domain\Chat\Support\Cards\RichText;
use Domain\Chat\Support\Marks\MarkContent;
use Domain\Chat\Tests\TestCase;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;

/**
 * A skill mark's dialog shows the skill's text and inspects the skill's page; a mark of a skill the journal no
 * longer has, or of a memory, shows nothing more than its line.
 */
#[TestsMachinery(MarkContent::class)]
final class MarkContentsTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_skill_mark_shows_the_skill_and_its_dialog_inspects_the_skill_page(): void
    {
        $skill = $this->app->make(SkillCatalogue::class)->all()[0];
        $shown = ActivityMarkType::SkillRead->snapshotOf($skill->key->key);
        $contents = $this->app->make(MarkContent::class);

        $pieces = $contents->elementsOf($shown);
        $inspected = $contents->destinationOf($shown);

        $argument = $inspected?->arguments[0];
        $this->assertSame([RichText::class], array_map(get_class(...), $pieces));
        $this->assertSame(['skill', $skill->key->key], [$argument?->name, $argument?->value]);
    }

    public function test_a_mark_of_a_skill_that_is_gone_or_of_a_memory_shows_nothing_more(): void
    {
        $contents = $this->app->make(MarkContent::class);

        $gone = $contents->elementsOf(ActivityMarkType::SkillRead->snapshotOf('no-such-skill'));
        $memory = $contents->elementsOf(ActivityMarkType::MemorySaved->snapshotOf('12'));

        $this->assertSame([[], []], [$gone, $memory]);
        $this->assertNull($contents->destinationOf(ActivityMarkType::MemorySaved->snapshotOf('12')));
    }
}
