<?php

declare(strict_types=1);

namespace Domain\Reminders\Tests\Unit\Skills;

use Domain\Reminders\Support\Skills\RemindersSkill;
use Domain\Reminders\Tests\TestCase;
use Tests\Support\Assertions\AssertsShippedSkillFiles;

/**
 * The Reminders skill names its Markdown file and renders from it: its purpose and every ## heading of the file are
 * published, in the file's order.
 */
final class RemindersSkillFileTest extends TestCase
{
    use AssertsShippedSkillFiles;

    public function test_it_publishes_its_purpose_and_every_heading_of_its_file(): void
    {
        $this->assertPublishesItsFile(
            RemindersSkill::class,
            'Reminders are things to do at a time.',
            base_path('domain/Reminders'),
            'domain/Reminders/resources/skills/reminders.md',
        );
    }
}
