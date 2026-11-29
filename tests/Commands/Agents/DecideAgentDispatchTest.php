<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\DecideAgentDispatch\DecideAgentDispatchCommand;
use App\Agents\Enums\DispatchDecision;
use App\Agents\Exceptions\DispatchRefused;
use App\Bus\Contracts\CommandBus;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentDispatchRequest;
use App\Models\Projects\Environment;
use App\Models\Projects\Project;
use App\Projects\Enums\ProjectSourceType;
use App\Projects\Enums\WorkspaceMode;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The owner decides a subagent request for another project once, on exactly the request shown: a second decision, a
 * request changed since it was shown, or a parent that no longer runs the session that asked, is refused (story
 * 'Choose a second project').
 */
#[TestsCommand(DecideAgentDispatchCommand::class)]
final class DecideAgentDispatchTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_declined_request_starts_nothing_and_is_decided_once(): void
    {
        $request = $this->requested();

        $this->decide($request, DispatchDecision::Declined, $request->digest);

        $this->assertSame(DispatchDecision::Declined, $request->fresh()?->decision);
        $this->assertRefusedWith(
            DispatchRefused::decidedAlready($request->id),
            fn () => $this->decide($request, DispatchDecision::Declined, $request->digest),
        );
    }

    public function test_a_request_other_than_the_one_shown_is_refused(): void
    {
        $request = $this->requested();

        $this->assertRefusedWith(
            DispatchRefused::changedSinceSeen($request->id),
            fn () => $this->decide($request, DispatchDecision::Approved, str_repeat('0', 64)),
        );
    }

    public function test_an_approval_after_the_parent_stopped_that_session_is_refused(): void
    {
        $request = $this->requested();
        $this->journal->agentCalled('Main')->retireAt(CarbonImmutable::now());

        $this->assertRefusedWith(
            DispatchRefused::parentGone($request->id),
            fn () => $this->decide($request, DispatchDecision::Approved, $request->digest),
        );
        $this->assertNull($request->fresh()?->decision);
    }

    private function requested(): AgentDispatchRequest
    {
        $parent = $this->journal->owner()->installProfiles()->signedStart('Main');
        $other = Environment::createForDefault(Project::create('other', 'Other'));

        return AgentDispatchRequest::create(
            Agent::query()->findOrFail($parent->agent->id),
            $parent->session->id,
            $other->project_id,
            ProjectSourceType::Installation,
            $other->id,
            WorkspaceMode::Direct,
            'read-only-helper',
            'Reviewer',
            'Read the queue.',
            strtolower((string) Str::ulid()),
        );
    }

    private function decide(AgentDispatchRequest $request, DispatchDecision $decision, string $digest): void
    {
        $this->app->make(CommandBus::class)->run(new DecideAgentDispatchCommand($request->id, $digest, $decision));
    }

    private function assertRefusedWith(DispatchRefused $expected, Closure $decide): void
    {
        $this->journal->assertRefused(
            DispatchRefused::class,
            $decide,
            fn (DispatchRefused $refusal) => $this->assertSame($expected->getMessage(), $refusal->getMessage()),
        );
    }
}
