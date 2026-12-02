<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Unit\Skills;

use Domain\Plans\Support\Skills\PlanSkill;
use Domain\Plans\Tests\TestCase;
use Tests\Support\Assertions\AssertsShippedSkillFiles;

/**
 * The Plans skill names its Markdown file and renders from it: its purpose and every ## heading of the file are
 * published, in the file's order.
 */
final class PlanSkillFileTest extends TestCase
{
    use AssertsShippedSkillFiles;

    public function test_it_publishes_its_purpose_and_every_heading_of_its_file(): void
    {
        $this->assertPublishesItsFile(
            PlanSkill::class,
            'A plan orders the work: phases of tasks, worked one phase after another.',
            base_path('domain/Plans'),
            'domain/Plans/resources/skills/plans.md',
        );
    }
}
