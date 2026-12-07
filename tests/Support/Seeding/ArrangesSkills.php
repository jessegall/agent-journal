<?php

declare(strict_types=1);

namespace Tests\Support\Seeding;

use App\Skills\Commands\CreateSkill\CreateSkillCommand;
use App\Skills\Commands\RefreshSkills\RefreshSkillsCommand;
use App\Skills\Dtos\SkillDraft;
use App\Skills\Dtos\SkillKey;
use App\Skills\Models\Skill;
use App\Skills\Models\SkillRevision;

/**
 * The journal's skills as a test needs them: made through the skill command and built into a generation through the
 * refresh command.
 */
trait ArrangesSkills
{
    /**
     * The actor in place makes the skill under this key at its first revision.
     */
    public function skill(string $key, SkillDraft $draft): self
    {
        $this->run(new CreateSkillCommand("create-{$key}", $key, $draft));

        return $this;
    }

    public function skillRevisionOf(string $key): SkillRevision
    {
        return Skill::query()->withoutGlobalScopes()->withKey(
            SkillKey::fromString($key),
        )->sole()->currentRevision()->firstOrFail();
    }

    /**
     * Builds the skills afresh into one generation, as skill:refresh does.
     */
    public function refreshSkills(): self
    {
        $this->app->forgetScopedInstances();
        $this->throughEntry(new RefreshSkillsCommand());

        return $this;
    }
}
