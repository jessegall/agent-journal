<?php

declare(strict_types=1);

namespace Tests\Machinery\Hosts;

use App\Agents\ContainerManifest;
use App\Agents\Drivers\Enums\StartProfileType;
use App\Agents\SecurityOptions;
use App\Files\ManifestMount;
use App\Hosts\ContainedPlans;
use App\Hosts\Enums\HostProcessPurpose;
use App\Hosts\Enums\RestartPolicy;
use App\Hosts\FolderWorkspace;
use App\Hosts\Protocol\HostProcessType;
use App\Support\HelperMounts;
use App\Values\ExecutionBudgets;
use App\Values\HostProcessPlan;
use Tests\Support\Agents\TestAgent;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A plan placed in its container: the files its program reads, such as an account's token, go to the container's
 * init on its command, and none is left for the host to open.
 */
#[TestsMachinery(ContainedPlans::class)]
final class ContainedPlansTest extends TestCase
{
    use RefreshHookDatabase;

    private const string IMAGE = 'registry.example/journal-helper@sha256:0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';

    private const string TOKEN = '/home/journal/.account/provider-token';

    public function test_the_files_a_contained_program_reads_go_to_its_init_and_none_to_the_host(): void
    {
        $this->journal->owner()
            ->chooseActiveAccounts()
            ->showDriverArrangements()
            ->idleAgent('Probe')
            ->enrollHost('Mac', [base_path()]);
        $this->journal->withAgent('Probe', fn (TestAgent $probed) => $probed
            ->openRuntime('Mac', base_path())
            ->passBuildProbe('Probe'));
        $plan = new HostProcessPlan(
            HostProcessPurpose::SignInProbe,
            HostProcessType::Pipe,
            RestartPolicy::Never,
            ['claude', 'auth', 'status'],
            [],
            '/workspace',
            $this->protectedContainer(),
            readFiles: [self::TOKEN],
        );

        $placed = $this->app->make(ContainedPlans::class)
            ->placed($plan, $this->journal->hostProcessCalled('Probe-sign-in'));

        $this->assertSame(
            [['--read-file='.self::TOKEN, '--', 'claude', 'auth', 'status'], []],
            [$placed->argv, $placed->readFiles],
        );
    }

    private function protectedContainer(): ContainerManifest
    {
        return ContainerManifest::make(
            self::IMAGE,
            'acme-s1',
            [
                ManifestMount::volume('acme-workspace-s1', '/workspace', false),
                ManifestMount::daemonBind('/srv/journal/accounts/a1', '/home/journal/.account', true),
                ManifestMount::daemonBind('/srv/journal/sessions/s1/executor', HelperMounts::EXECUTOR_TARGET, true),
                ManifestMount::daemonBind('/srv/journal/sessions/s1/bridge', HelperMounts::BRIDGE_TARGET, true),
            ],
            ExecutionBudgets::defaults(),
            HelperMounts::contained('acme', '/srv/journal/accounts/a1', new FolderWorkspace('main'), []),
            SecurityOptions::none(),
            false,
            StartProfileType::ProtectedAccount,
        );
    }
}
