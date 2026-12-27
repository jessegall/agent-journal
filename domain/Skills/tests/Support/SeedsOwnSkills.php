<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Support;

use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Resources\SkillResource;

/**
 * Seeds a skill of the signed-in actor.
 */
trait SeedsOwnSkills
{
    /**
     * A new skill on messages.
     */
    private function skill(): SkillResource
    {
        $this->actor();

        return $this->dispatch(
            new CreateSkillCommand(
                CreateSkillData::new(
                    name: 'Messages',
                    description: 'Read before answering messages.',
                    body: '# Messages',
                ),
            ),
        );
    }
}
