<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Unit\Skills;

use Domain\Memory\Support\Skills\MemorySkill;
use Domain\Memory\Tests\TestCase;
use Tests\Support\Assertions\AssertsShippedSkillFiles;

/**
 * The Memory skill names its Markdown file and renders from it: its purpose and every ## heading of the file are
 * published, in the file's order.
 */
final class MemorySkillFileTest extends TestCase
{
    use AssertsShippedSkillFiles;

    public function test_it_publishes_its_purpose_and_every_heading_of_its_file(): void
    {
        $this->assertPublishesItsFile(
            MemorySkill::class,
            'Memories keep what matters beyond your context window.',
            base_path('domain/Memory'),
            'domain/Memory/resources/skills/memory.md',
        );
    }
}
