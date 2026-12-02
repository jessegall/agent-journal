<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Unit\Skills;

use Domain\Tasks\Support\Skills\TasksSkill;
use Domain\Tasks\Tests\TestCase;
use Tests\Support\Assertions\AssertsShippedSkillFiles;

/**
 * The Tasks skill names its Markdown file and renders from it: its purpose and every ## heading of the file are
 * published, in the file's order.
 */
final class TasksSkillFileTest extends TestCase
{
    use AssertsShippedSkillFiles;

    public function test_it_publishes_its_purpose_and_every_heading_of_its_file(): void
    {
        $this->assertPublishesItsFile(
            TasksSkill::class,
            'A task is one unit of work, from open to finished.',
            base_path('domain/Tasks'),
            'domain/Tasks/resources/skills/tasks.md',
        );
    }
}
