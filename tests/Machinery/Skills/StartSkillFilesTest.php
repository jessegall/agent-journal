<?php

declare(strict_types=1);

namespace Tests\Machinery\Skills;

use App\Agents\Values\PlanFile;
use App\Models\Agents\AgentSession;
use App\Skills\Commands\DisableSkill\DisableSkillCommand;
use App\Skills\StartSkillFiles;
use Tests\Support\Agents\TestAgent;
use Tests\Support\Agents\TestSession;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\TestCase;

/**
 * A session's start writes the skills it was handed into its driver's skill folder, and nothing when it was handed none.
 */
#[TestsMachinery(StartSkillFiles::class)]
final class StartSkillFilesTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = [
        'skill_generations',
        'skill_requests',
        'skill_revisions',
        'skills',
        'number_groups',
        'command_receipts',
        'process_runs',
        'part_runs',
        'agent_stacks',
        'disabled_skills',
        'profile_skills',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Writer')->agent('Reader');
    }

    public function test_a_handed_session_writes_each_skill_in_its_drivers_folder(): void
    {
        $this->journal->refreshSkills()->actAs('Owner');
        $this->journal->withAgent('Writer', fn (TestAgent $writer) => $writer
            ->session(fn (TestSession $session) => $session->handSkills()));
        $session = AgentSession::findById($this->journal->sessionOf('Writer')->id);

        $names = array_map(
            fn (PlanFile $file) => $file->name,
            $this->app->make(StartSkillFiles::class)->of($session->id),
        );

        $this->journal->assertResult(
            [true, true],
            [
                $names !== [],
                array_all($names, fn (string $name) => str_starts_with($name, 'journal-skills/')),
            ],
        );
    }

    public function test_a_skill_switched_off_after_the_start_is_no_longer_written(): void
    {
        $this->journal->refreshSkills()->actAs('Owner');
        $this->journal->withAgent('Writer', fn (TestAgent $writer) => $writer
            ->session(fn (TestSession $session) => $session->handSkills()));
        $session = AgentSession::findById($this->journal->sessionOf('Writer')->id);
        $switchedOff = array_values(array_diff($session->skill_keys, ['journal']))[0];

        $this->journal->asOwner(new DisableSkillCommand($switchedOff));
        $names = array_map(
            fn (PlanFile $file) => $file->name,
            $this->app->make(StartSkillFiles::class)->of($session->id),
        );

        $this->journal->assertResult(
            [false, true],
            [
                array_any($names, fn (string $name) => str_contains($name, "/{$switchedOff}/")),
                array_any($names, fn (string $name) => str_contains($name, '/journal/')),
            ],
        );
    }

    public function test_a_session_handed_no_skills_writes_none(): void
    {
        $session = $this->journal->sessionOf('Reader');

        $this->journal->assertResult([], $this->app->make(StartSkillFiles::class)->of($session->id));
    }
}
