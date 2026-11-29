<?php

declare(strict_types=1);

namespace Tests\Machinery\Connections;

use App\Connections\Exceptions\IntegrationRefused;
use App\Connections\Integrations\Enums\HookRunState;
use App\Connections\Integrations\ModuleScripts;
use App\Hosts\HelperContainerRunner;
use App\Models\Connections\ExternalAuthorization;
use App\Models\Connections\IntegrationAccount;
use App\Models\Connections\IntegrationHookRun;
use Tests\Support\Connections\ArrangesConnectAttempts;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A module's approved script runs only apart from everything else (doc 169 revision 5, sections 3 to 5, 8 and 23 to
 * 24): its own unprivileged user, no network, no journal mount or engine socket, a small scratch folder and fixed
 * limits; with no isolated runner set up it is refused, and a hook runs once per account and generation.
 */
final class ModuleScriptsTest extends TestCase
{
    use ArrangesConnectAttempts;
    use RefreshHookDatabase;

    public function test_a_script_runs_alone_with_its_own_user_no_network_no_mounts_and_fixed_limits(): void
    {
        $run = $this->app->make(HelperContainerRunner::class)
            ->moduleScript('journal-script-runner:1', "<?php echo 'hi';", ['MODULE_INPUT={}'], 5000)
            ->toArray();
        $manifest = $run['manifest'];

        $this->assertSame('none', $manifest['network']);
        $this->assertSame([], $manifest['mounts']);
        $this->assertSame([], $manifest['volumes']);
        $this->assertSame([], $manifest['capabilities']);
        $this->assertSame('64901:64901', $manifest['user']);
        $this->assertTrue($manifest['isReadOnlyRoot']);
        $this->assertSame(268_435_456, $manifest['budgets']['memoryBytes']);
        $this->assertSame(32, $manifest['budgets']['processes']);
        $this->assertSame(5000, $run['deadlineMs']);
        $this->assertSame("<?php echo 'hi';", base64_decode((string) $run['input']));
    }

    public function test_with_no_isolated_runner_set_up_a_script_is_refused(): void
    {
        config(['journal.integrations.script_runner_image' => '']);

        $this->assertThrows(
            fn () => $this->app->make(ModuleScripts::class)->runOf('gitlab', 'summary', []),
            IntegrationRefused::class,
        );
    }

    public function test_a_hook_runs_once_per_account_and_generation(): void
    {
        $authorization = ExternalAuthorization::claim($this->connectOwner(), 'https://gitlab.com', 'client-1', '42', ExternalAuthorization::NO_TENANT);
        $account = IntegrationAccount::attach($this->connectOwner(), $this->connectApplication(), $authorization, 'ada', ['read_api'], 'grant-1');

        $first = IntegrationHookRun::claim(hash('sha256', 'run-1'), 'acme', 'summary', $account->id);
        $again = IntegrationHookRun::claim(hash('sha256', 'run-1'), 'acme', 'summary', $account->id);

        $this->assertTrue($first->isDefined());
        $this->assertTrue($again->isEmpty());

        $first->get()->refuse('no isolated script runner is set up on this journal');

        $this->assertSame(HookRunState::Refused, $first->get()->fresh()?->state);
    }
}
