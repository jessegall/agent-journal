<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Machinery;

use App\Skills\Contracts\SkillRepository;
use Domain\Chat\Enums\ActivityMarkKind;
use Domain\Chat\Support\Cards\Button;
use Domain\Chat\Support\Cards\RichText;
use Domain\Chat\Support\Marks\MarkContents;
use Domain\Chat\Tests\TestCase;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;

/**
 * A skill mark's dialog shows the skill's text with a button that opens the skill; a mark of a skill the journal no
 * longer has, or of a memory, shows nothing more than its line.
 */
#[TestsMachinery(MarkContents::class)]
final class MarkContentsTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_skill_mark_shows_the_skill_and_a_button_that_opens_it(): void
    {
        $skill = $this->app->make(SkillRepository::class)->all()[0];
        $shown = ActivityMarkKind::SkillRead->snapshotOf($skill->key->key);

        $parts = $this->app->make(MarkContents::class)->partsOf($shown);

        $argument = $parts[1]->target->arguments[0];
        $this->assertSame([RichText::class, Button::class], array_map(get_class(...), $parts));
        $this->assertSame(['skill', $skill->key->key], [$argument->name, $argument->value]);
    }

    public function test_a_mark_of_a_skill_that_is_gone_or_of_a_memory_shows_nothing_more(): void
    {
        $contents = $this->app->make(MarkContents::class);

        $gone = $contents->partsOf(ActivityMarkKind::SkillRead->snapshotOf('no-such-skill'));
        $memory = $contents->partsOf(ActivityMarkKind::MemorySaved->snapshotOf('12'));

        $this->assertSame([[], []], [$gone, $memory]);
    }
}
