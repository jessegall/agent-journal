<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\AgentCreation;
use App\Agents\Commands\RenewRuntimeLease\RenewRuntimeLeaseCommand;
use App\Agents\Drivers\Enums\DriverType;
use App\Agents\Values\RuntimeIntent;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentRuntime;
use App\Models\Projects\PlacementGrant;
use App\Models\Projects\ProjectBinding;
use App\Projects\Enums\WorkspaceMode;
use App\Projects\Values\PlacementTuple;
use App\Sessions\AgentRuntimes;
use App\Sessions\StartSessions;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Fixtures\Agents\TestSelections;
use Tests\Support\CommitsHookRows;
use Tests\Support\Connections\ConnectsProjects;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

/**
 * A live main runtime renews its lease by server time; an ended session and another agent's runtime in the binding
 * root are refused their lease.
 */
#[TestsCommand(RenewRuntimeLeaseCommand::class)]
final class RenewRuntimeLeaseTest extends TestCase
{
    use CommitsHookRows;
    use ConnectsProjects;

    private const array TABLES = [
        'connection_audits',
        'project_invitations',
        'install_attempts',
        'project_bindings',
        'project_environments',
        'projects',
        'agent_runtimes',
        'agent_sessions',
        'agents',
        'hosts',
        'settings_records',
        'users',
    ];

    private const string INSTALLATION_SECRET = 'installation-secret-aaaaaaaaaaaaaaaa';

    public function test_a_live_main_runtime_renews_its_lease_by_server_time(): void
    {
        $binding = $this->connected();
        $runtime = $this->runtimeOf(Agent::query()->findOrFail($binding->main_agent_id), $binding);

        $lease = $this->renew($binding, $runtime)->assertOk();

        $this->assertSame($runtime->id, $lease->json('runtimeId'));
        $this->assertSame(1, $lease->json('generation'));
        $this->assertTrue(CarbonImmutable::parse($lease->json('expiresAt'))->isAfter($lease->json('serverTime')));
    }

    public function test_a_runtime_whose_start_claimed_its_grant_renews_its_lease(): void
    {
        $binding = $this->connected();
        $runtime = $this->runtimeOf(Agent::query()->findOrFail($binding->main_agent_id), $binding);
        $runtime->claimStartGrant();

        $this->renew($binding, $runtime)->assertOk();
    }

    public function test_a_runtime_whose_root_was_replaced_since_its_grant_is_refused_its_lease(): void
    {
        $binding = $this->connected();
        $runtime = $this->runtimeOf(Agent::query()->findOrFail($binding->main_agent_id), $binding);
        $binding->forceFill(['root_identity' => '1:2:3'])->save();

        $this->renew($binding, $runtime)->assertForbidden();
    }

    public function test_an_ended_session_is_refused_its_lease(): void
    {
        $binding = $this->connected();
        $runtime = $this->runtimeOf(Agent::query()->findOrFail($binding->main_agent_id), $binding);
        $runtime->session->endAt(CarbonImmutable::now());

        $this->renew($binding, $runtime)->assertForbidden();
    }

    public function test_another_agents_runtime_in_the_binding_root_is_refused_its_lease(): void
    {
        $binding = $this->connected();
        $runtime = $this->runtimeOf(
            AgentCreation::create('Stranger '.Str::random(6), 'main-agent', $binding->workspace(WorkspaceMode::Direct)),
            $binding,
        );

        $this->renew($binding, $runtime)->assertForbidden();
    }

    public function test_the_presence_receipt_names_the_authority_generation(): void
    {
        $binding = $this->connected();

        $receipt = $this->signedRelayCall(
            $this->relayCredential(self::INSTALLATION_SECRET),
            "/host/bindings/{$binding->id}/presence",
            [
                'bootId' => 'boot-1', 'sequence' => 1, 'release' => '1.0.0',
                'provisioning' => 'succeeded', 'isTakeover' => false,
            ],
            (string) Str::uuid(),
        )->assertOk();

        $this->assertSame($binding->authority_generation, $receipt->json('authorityGeneration'));
    }

    private function connected(): ProjectBinding
    {
        $this->issueLine('the-code');
        $redeemed = $this->redeemLine('the-code', self::INSTALLATION_SECRET)->assertCreated();

        return ProjectBinding::query()->whereKey($redeemed->json('bindingId'))->sole();
    }

    private function runtimeOf(Agent $agent, ProjectBinding $binding): AgentRuntime
    {
        $started = $this->app->make(StartSessions::class)->start(
            $agent,
            TestSelections::of('claude-code'),
            TestSelections::requestId(),
        );
        $intent = new RuntimeIntent(
            $binding->host_id,
            $binding->canonical_root,
            'claude-code',
            '1.0.0',
            'default',
            DriverType::Terminal,
            null,
            null,
            null,
        );
        [$runtime] = $this->app->make(AgentRuntimes::class)->open($started->session, $intent, 'start-token');
        $runtime->load('session');
        // Opening the binding's main runtime grants its placement, as OpenBindingMainRuntime does.
        PlacementGrant::create(PlacementTuple::current(
            ProjectBinding::query()->findOrFail($binding->id),
            Agent::query()->findOrFail($agent->id),
        ));

        return $runtime;
    }

    private function renew(ProjectBinding $binding, AgentRuntime $runtime): TestResponse
    {
        return $this->signedRelayCall(
            $this->relayCredential(self::INSTALLATION_SECRET),
            "/host/bindings/{$binding->id}/runtimes/{$runtime->id}/lease",
            ['authorityGeneration' => $binding->authority_generation, 'runtimeGeneration' => 1],
            (string) Str::uuid(),
        );
    }
}
