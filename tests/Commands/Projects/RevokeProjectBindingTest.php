<?php

declare(strict_types=1);

namespace Tests\Commands\Projects;

use App\Agents\AgentCreation;
use App\Connections\Enums\BindingReadiness;
use App\Connections\Enums\ConnectionAuditType;
use App\Exceptions\CrossProjectEdge;
use App\Hosts\Exceptions\HostRoleRefused;
use App\Models\Agents\Agent;
use App\Models\Projects\ConnectionAudit;
use App\Models\Projects\Environment;
use App\Models\Projects\InstallAttempt;
use App\Models\Projects\Project;
use App\Models\Projects\ProjectBinding;
use App\Models\Projects\ProjectInvitation;
use App\Projects\Commands\RevokeProjectBinding\RevokeProjectBindingCommand;
use App\Projects\Values\BindingFolder;
use App\Projects\Values\BindingOutcome;
use App\Projects\Values\InvitationCode;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Support\CommitsHookRows;
use Tests\Support\Connections\ConnectsProjects;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

/**
 * Two tabs revoking one binding get its one revocation time and one audit entry.
 */
#[TestsCommand(RevokeProjectBindingCommand::class)]
final class RevokeProjectBindingTest extends TestCase
{
    use CommitsHookRows;
    use ConnectsProjects;

    private const array TABLES = [
        'command_receipts',
        'connection_audits',
        'project_invitations',
        'install_attempts',
        'project_bindings',
        'project_environments',
        'projects',
        'agent_runtimes',
        'agents',
        'hosts',
        'settings_records',
        'users',
    ];

    private const string INSTALLATION_SECRET = 'installation-secret-aaaaaaaaaaaaaaaa';

    public function test_the_console_revokes_a_connected_folder_and_its_host_as_the_owner(): void
    {
        $this->issueLine('code-one');
        $binding = (string) $this->redeemLine('code-one', self::INSTALLATION_SECRET)->assertCreated()->json('bindingId');

        $this->artisan('connections:revoke', ['binding' => $binding])->assertSuccessful();

        $revoked = ProjectBinding::query()->with('host')->findOrFail($binding);
        $this->assertSame([true, true], [$revoked->isRevoked(), $revoked->host->isRevoked()]);
    }

    public function test_two_tabs_revoking_one_binding_get_its_one_revocation_time_and_one_audit(): void
    {
        $this->issueLine('code-one');
        $binding = (string) $this->redeemLine(
            'code-one',
            'installation-secret-aaaaaaaaaaaaaaaa',
        )->assertCreated()->json('bindingId');

        $first = $this->journal->asOwner(new RevokeProjectBindingCommand($binding));
        $this->travel(5)->seconds();
        $second = $this->journal->asOwner(new RevokeProjectBindingCommand($binding));

        $revoked = ProjectBinding::query()->findOrFail($binding);
        $this->assertSame(
            [BindingOutcome::REVOKED, BindingOutcome::ALREADY_REVOKED],
            [$first->result, $second->result],
        );
        $this->assertSame([$revoked->revokedAtText, $revoked->revokedAtText], [$first->revokedAt, $second->revokedAt]);
        $this->assertSame(2, $revoked->authority_generation);
        $this->assertCount(1, array_filter(
            self::newestAudits(),
            fn (ConnectionAudit $audit) => $audit->type === ConnectionAuditType::BindingRevoked,
        ));
    }

    public function test_a_live_bindings_relay_claims_on_a_shared_route_until_the_binding_is_revoked(): void
    {
        $this->issueLine('the-code');
        $binding = (string) $this->redeemLine('the-code', self::INSTALLATION_SECRET)->assertCreated()->json('bindingId');

        $this->relayClaim()->assertOk();

        $this->journal->asOwner(new RevokeProjectBindingCommand($binding));

        $this->relayClaim()->assertUnauthorized();
        $this->assertSame(1, ProjectBinding::query()->count());
    }

    public function test_a_relay_is_refused_an_enrolled_hosts_route(): void
    {
        $this->issueLine('the-code');
        $binding = ProjectBinding::query()->with('host')->findOrFail(
            $this->redeemLine('the-code', self::INSTALLATION_SECRET)->assertCreated()->json('bindingId'),
        );

        $this->signedRelayCall($this->relayCredential(self::INSTALLATION_SECRET), '/host/sign-ins/claim', [], (string) Str::uuid())
            ->assertForbidden()
            ->assertJsonPath('message', HostRoleRefused::forEnrolledOnly($binding->host_id)->getMessage());
    }

    public function test_a_revoked_bindings_host_is_refused_while_the_projects_other_binding_answers(): void
    {
        $this->issueLine('code-one');
        $first = ProjectBinding::query()->findOrFail(
            $this->redeemLine('code-one', 'installation-secret-aaaaaaaaaaaaaaaa')->assertCreated()->json('bindingId'),
        );
        ProjectInvitation::create(
            InstallAttempt::create($this->owner->id, 'join-action', $this->mainOf(Project::query()->sole())),
            InvitationCode::digestOf('code-two'),
        );
        $this->redeemLine('code-two', 'installation-secret-bbbbbbbbbbbbbbbb')->assertCreated();

        $this->journal->asOwner(new RevokeProjectBindingCommand($first->id));

        $this->relayClaim('installation-secret-aaaaaaaaaaaaaaaa')->assertUnauthorized();
        $revoked = ProjectBinding::query()->findOrFail($first->id);
        $this->assertSame(BindingReadiness::Revoked, $revoked->readinessAt(CarbonImmutable::now()));
        $this->assertSame(2, $revoked->authority_generation);
        $this->assertSame(2, ProjectBinding::query()->where('project_id', $first->project_id)->count());
        $this->recoverBinding('installation-secret-bbbbbbbbbbbbbbbb')->assertOk();
    }

    public function test_every_step_is_audited_with_its_actor_and_no_secret(): void
    {
        $this->issueByOwner('action-1');
        $line = $this->issueByOwner('action-1');
        preg_match('#/install/([A-Za-z0-9_-]+) #', (string) $line['installLine'], $match);
        $binding = $this->redeemLine($match[1], 'installation-secret-aaaaaaaaaaaaaaaa')->assertCreated()->json('bindingId');
        $this->recoverBinding('installation-secret-aaaaaaaaaaaaaaaa')->assertOk();
        $this->journal->asOwner(new RevokeProjectBindingCommand($binding));

        $audits = array_reverse(self::newestAudits());

        $this->assertSame(
            [
                ConnectionAuditType::Issued,
                ConnectionAuditType::Replaced,
                ConnectionAuditType::Redeemed,
                ConnectionAuditType::Recovered,
                ConnectionAuditType::BindingRevoked,
            ],
            array_map(fn (ConnectionAudit $audit) => $audit->type, $audits),
        );
        $stored = (string) json_encode(array_map(fn (ConnectionAudit $audit) => $audit->getAttributes(), $audits));
        $this->assertStringNotContainsString($match[1], $stored);
        $this->assertStringNotContainsString($this->relayCredential('installation-secret-aaaaaaaaaaaaaaaa'), $stored);
        $this->assertStringNotContainsString('/Users/owner/shop', $stored);
    }

    public function test_a_binding_refuses_a_main_agent_of_another_project(): void
    {
        $this->issueLine('the-code');
        $binding = ProjectBinding::query()->with('host')->findOrFail(
            $this->redeemLine('the-code', self::INSTALLATION_SECRET)->assertCreated()->json('bindingId'),
        );
        $project = Project::query()->sole();
        $profile = Agent::query()->findOrFail($binding->main_agent_id)->profile_key;
        $stranger = AgentCreation::create(
            'stranger',
            $profile,
            Environment::createForDefault(Project::create('other', 'Other'))->installation_workspace,
        );

        $this->expectException(CrossProjectEdge::class);

        ProjectBinding::create(
            $binding->host,
            $project,
            $this->mainOf($project),
            $stranger,
            new BindingFolder('root-two', '/Users/owner/other', 'Laptop', 'installation-secret-cccccccccccccccc'),
        );
    }

    private function relayClaim(): TestResponse
    {
        return $this->signedRelayCall(
            $this->relayCredential(self::INSTALLATION_SECRET),
            '/host/instructions/claim?limit=1&wait=0',
            [],
            (string) Str::uuid(),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function issueByOwner(string $issuanceKey): array
    {
        return $this->issuedLine(['issuanceKey' => $issuanceKey]);
    }

    private function recoverBinding(string $installationSecret): TestResponse
    {
        return $this->signedRelayCall(
            $this->relayCredential($installationSecret),
            '/api/project-connections/recover',
            ['installationSecret' => $installationSecret],
            (string) Str::uuid(),
        );
    }

    /**
     * The ten newest connection audit steps, newest first.
     *
     * @return list<ConnectionAudit>
     */
    private static function newestAudits(): array
    {
        return array_values(ConnectionAudit::query()->newestFirst()->limit(10)->get()->all());
    }

    /**
     * The project's Main environment, which its first line made.
     */
    private function mainOf(Project $project): Environment
    {
        return Environment::findListedOfProjects([$project->id])[0];
    }
}
