<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Seeding;

use App\Agents\Models\AgentSession;
use App\Deprecated\Skills\Commands\CreateSkill\CreateSkillCommand;
use App\Deprecated\Skills\Commands\HandSessionSkills\HandSessionSkillsCommand;
use App\Deprecated\Skills\Commands\RefreshSkills\RefreshSkillsCommand;
use App\Deprecated\Skills\Dtos\SkillDraft;
use App\Deprecated\Skills\Dtos\SkillKey;
use App\Deprecated\Skills\Models\Skill;
use App\Deprecated\Skills\Models\SkillRevision;
use App\Deprecated\Skills\SessionSkillService;
use App\Deprecated\Support\Files\Dtos\FilePath;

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
     * Hands the session the skills of the ready generation and writes them into its skills folder, as claiming a
     * turn's start does; gives back that folder.
     */
    public function handSkillsTo(AgentSession $session): FilePath
    {
        $this->asSystem(new HandSessionSkillsCommand($session->id));

        $resource = $session->refresh()->load('skillGeneration')->asResource();

        return $this->app->make(SessionSkillService::class)->writeFolder($resource);
    }

    /**
     * Builds the skills afresh into one generation, as skill:refresh does.
     */
    public function refreshSkills(): self
    {
        $this->app->forgetScopedInstances();
        $this->asSystem(new RefreshSkillsCommand(), 'skill refresh');

        return $this;
    }
}
