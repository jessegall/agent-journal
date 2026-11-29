<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\DispatchAgent\DispatchAgentCommand;
use App\Agents\Exceptions\DispatchRefused;
use App\Bus\Contracts\CommandBus;
use App\Models\Agents\Agent;
use App\Models\Projects\Environment;
use App\Models\Projects\Project;
use App\Projects\Enums\ProjectSourceType;
use App\Projects\Enums\WorkspaceMode;
use App\Values\ProfileKey;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A parent dispatches a helper in its own project: a helper of another project waits for its owner's approval, a
 * writer that must finish on a clean worktree never shares the files directly, and no one but a running agent
 * dispatches; each refusal makes no agent (stories 'Default to parent's project', 'Keep child approvals').
 */
#[TestsCommand(DispatchAgentCommand::class)]
final class DispatchAgentTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_helper_on_another_project_needs_its_owners_approval_and_makes_nothing(): void
    {
        $parent = $this->journal->owner()->installProfiles()->signedStart('Main');
        $other = Environment::createForDefault(Project::create('other', 'Other'));
        $this->journal->actAsAgentIds($parent->agent->id, $parent->session->id);
        $agents = Agent::query()->count();

        $this->assertRefusedWith(
            DispatchRefused::approvalNeeded(),
            new DispatchAgentCommand(
                strtolower((string) Str::ulid()),
                ProfileKey::from('read-only-helper'),
                'Reviewer',
                'Read the queue.',
                ProjectSourceType::Installation,
                $other->id,
            ),
        );
        $this->assertSame($agents, Agent::query()->count());
    }

    public function test_a_writer_that_must_finish_clean_is_refused_the_files_directly(): void
    {
        $parent = $this->journal->owner()->installProfiles()->signedStart('Main');
        $this->journal->actAsAgentIds($parent->agent->id, $parent->session->id);

        $this->assertRefusedWith(
            DispatchRefused::cleanWorktreeNeedsIsolation('writing-helper'),
            new DispatchAgentCommand(
                strtolower((string) Str::ulid()),
                ProfileKey::from('writing-helper'),
                'Writer',
                'Fix the queue.',
                workspaceMode: WorkspaceMode::Direct,
            ),
        );
    }

    public function test_only_an_agent_with_a_running_session_dispatches(): void
    {
        $this->journal->owner()->installProfiles();

        $this->assertRefusedWith(
            DispatchRefused::noParentAgent(),
            new DispatchAgentCommand(
                strtolower((string) Str::ulid()),
                ProfileKey::from('read-only-helper'),
                'Reviewer',
                'Read the queue.',
            ),
        );
    }

    private function assertRefusedWith(DispatchRefused $expected, DispatchAgentCommand $command): void
    {
        $this->journal->assertRefused(
            DispatchRefused::class,
            fn () => $this->app->make(CommandBus::class)->run($command),
            fn (DispatchRefused $refusal) => $this->assertSame($expected->getMessage(), $refusal->getMessage()),
        );
    }
}
