<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Unit\Skills;

use Domain\Rules\Support\Skills\RulesSkill;
use Domain\Rules\Tests\TestCase;
use Tests\Support\Assertions\AssertsShippedSkillFiles;

/**
 * The Rules skill names its Markdown file and renders from it: its purpose and every ## heading of the file are
 * published, in the file's order.
 */
final class RulesSkillFileTest extends TestCase
{
    use AssertsShippedSkillFiles;

    public function test_it_publishes_its_purpose_and_every_heading_of_its_file(): void
    {
        $this->assertPublishesItsFile(
            RulesSkill::class,
            'Rules are what every agent of the project must follow.',
            base_path('domain/Rules'),
            'domain/Rules/resources/skills/rules.md',
        );
    }
}
