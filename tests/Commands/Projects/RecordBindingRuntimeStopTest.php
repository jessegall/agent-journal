<?php

declare(strict_types=1);

namespace Tests\Commands\Projects;

use App\Models\Agents\Agent;
use App\Models\Projects\BindingRuntimeLease;
use App\Models\Projects\PlacementGrant;
use App\Models\Projects\ProjectBinding;
use App\Projects\Commands\RecordBindingRuntimeStop\RecordBindingRuntimeStopCommand;
use App\Projects\Commands\RevokeProjectBinding\RevokeProjectBindingCommand;
use App\Projects\Values\PlacementTuple;
use Carbon\CarbonImmutable;
use Tests\Support\CommitsHookRows;
use Tests\Support\Connections\ConnectsProjects;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

/**
 * An ended lease reads stop unconfirmed until its stop receipt arrives; a repeated receipt changes nothing. Each
 * runtime of a folder holds its own lease, and revoking the binding ends every lease and grant on it.
 */
#[TestsCommand(RecordBindingRuntimeStopCommand::class)]
final class RecordBindingRuntimeStopTest extends TestCase
{
    use CommitsHookRows;
    use ConnectsProjects;

    private const array TABLES = [
        'binding_runtime_leases', 'placement_grants', 'command_receipts', 'connection_audits', 'project_invitations',
        'install_attempts', 'project_bindings',
        'project_environments', 'projects', 'agent_runtimes', 'agents', 'hosts', 'settings_records', 'users',
    ];

    public function test_an_ended_lease_reads_stop_unconfirmed_until_its_stop_receipt_and_a_repeat_changes_nothing(): void
    {
        $this->issueLine('the-code');
        $binding = (string) $this->redeemLine('the-code', 'installation-secret-aaaaaaaaaaaaaaaa')->assertCreated()->json('bindingId');
        $this->notifyClaudeCode('installation-secret-aaaaaaaaaaaaaaaa', $binding);
        $runtime = '01JAAAAAAAAAAAAAAAAAAAAAAA';
        $grant = $this->grantOn($binding);
        BindingRuntimeLease::create($this->bindingOf($binding), $runtime, 1, $grant, CarbonImmutable::now()->subMinute());

        $this->assertTrue($this->bindingOf($binding)->isStopUnconfirmedAt(CarbonImmutable::now()));

        $this->stop($binding, $runtime);
        $this->stop($binding, $runtime);

        $this->assertFalse($this->bindingOf($binding)->isStopUnconfirmedAt(CarbonImmutable::now()));
    }

    public function test_two_runtimes_hold_two_leases_each_ending_alone_and_a_revocation_ends_both(): void
    {
        $this->issueLine('the-code');
        $binding = (string) $this->redeemLine('the-code', 'installation-secret-aaaaaaaaaaaaaaaa')->assertCreated()->json('bindingId');
        $this->notifyClaudeCode('installation-secret-aaaaaaaaaaaaaaaa', $binding);
        $grant = $this->grantOn($binding);
        $later = CarbonImmutable::now()->addMinutes(5);
        BindingRuntimeLease::create($this->bindingOf($binding), '01JAAAAAAAAAAAAAAAAAAAAAAA', 1, $grant, $later);
        BindingRuntimeLease::create($this->bindingOf($binding), '01JBBBBBBBBBBBBBBBBBBBBBBB', 1, $grant, $later);

        $this->stop($binding, '01JAAAAAAAAAAAAAAAAAAAAAAA');
        $held = fn () => BindingRuntimeLease::query()->orderBy('runtime_id')->get()
            ->map(fn (BindingRuntimeLease $lease) => $lease->revoked_at === null && $lease->stop_confirmed_at === null)
            ->all();
        $afterOneStop = $held();
        $this->journal->asOwner(new RevokeProjectBindingCommand($binding));

        $this->assertSame(
            [[false, true], [false, false], true],
            [$afterOneStop, $held(), $grant->fresh()?->revoked_at !== null],
        );
    }

    /**
     * The placement grant of the binding's main agent, as opening its runtime makes it.
     */
    private function grantOn(string $binding): PlacementGrant
    {
        $folder = $this->bindingOf($binding);

        return PlacementGrant::create(
            PlacementTuple::current($folder, Agent::query()->findOrFail($folder->main_agent_id)),
        );
    }

    /**
     * The relay's stop receipt for the runtime, as the binding's host reports it.
     */
    private function stop(string $binding, string $runtime): void
    {
        $this->journal->asSystem(
            new RecordBindingRuntimeStopCommand($this->bindingOf($binding)->host_id, $binding, $runtime),
        );
    }

    private function bindingOf(string $binding): ProjectBinding
    {
        // Read as the connected folders page reads it, with its leases.
        $page = ProjectBinding::findPageAfter(null)->items();

        return array_values(array_filter($page, fn (ProjectBinding $row) => $row->id === $binding))[0];
    }
}
