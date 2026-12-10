<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Unit\Skills;

use App\Deprecated\Skills\Conditions\EveryoneSkillCondition;
use Domain\Chat\Support\Skills\ChatSkill;
use Domain\Chat\Tests\TestCase;
use Tests\Deprecated\Support\Assertions\AssertsShippedSkillFiles;

/**
 * The Messages skill names its Markdown file and renders from it: its purpose and every ## heading of the file are
 * published, in the file's order. Every agent is handed it, as a subagent's work comes through its inbox.
 */
final class ChatSkillFileTest extends TestCase
{
    use AssertsShippedSkillFiles;

    public function test_it_publishes_its_purpose_and_every_heading_of_its_file(): void
    {
        $this->assertPublishesItsFile(
            ChatSkill::class,
            base_path('domain/Chat'),
            'domain/Chat/resources/skills/messages.md',
        );
    }

    public function test_every_agent_is_handed_it(): void
    {
        $this->assertInstanceOf(EveryoneSkillCondition::class, new ChatSkill()->condition());
    }
}
