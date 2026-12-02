<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Unit\Skills;

use Domain\Chat\Support\Skills\ChatSkill;
use Domain\Chat\Tests\TestCase;
use Tests\Support\Assertions\AssertsShippedSkillFiles;

/**
 * The Messages skill names its Markdown file and renders from it: its purpose and every ## heading of the file are
 * published, in the file's order.
 */
final class ChatSkillFileTest extends TestCase
{
    use AssertsShippedSkillFiles;

    public function test_it_publishes_its_purpose_and_every_heading_of_its_file(): void
    {
        $this->assertPublishesItsFile(
            ChatSkill::class,
            'Messages are how users and agents talk in the journal.',
            base_path('domain/Chat'),
            'domain/Chat/resources/skills/messages.md',
        );
    }
}
