<?php

declare(strict_types=1);

namespace Domain\Sequences\Tests\Unit\Skills;

use Domain\Sequences\Support\Skills\SequencesSkill;
use Domain\Sequences\Tests\TestCase;
use Tests\Support\Assertions\AssertsShippedSkillFiles;

/**
 * The Sequences skill names its Markdown file and renders from it: its purpose and every ## heading of the file are
 * published, in the file's order.
 */
final class SequencesSkillFileTest extends TestCase
{
    use AssertsShippedSkillFiles;

    public function test_it_publishes_its_purpose_and_every_heading_of_its_file(): void
    {
        $this->assertPublishesItsFile(
            SequencesSkill::class,
            'Sequences are steps you follow one at a time.',
            base_path('domain/Sequences'),
            'domain/Sequences/resources/skills/sequences.md',
        );
    }
}
