<?php

declare(strict_types=1);

namespace Tests\Automation;

use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Records\RecordReference;
use Domain\Automation\Enums\CheckStatus;
use Domain\Automation\Support\AgentCheckRunner;
use Domain\Automation\Tests\Support\RunsAgentChecks;
use Domain\Core\Agents\Models\Agent;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Secrets\Support\ProfileSecretGrant;
use Domain\Secrets\Tests\Support\SeedsSecrets;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AgentCheckRunner::class)]
final class AgentCheckSecretsTest extends EngineTestCase
{
    use RunsAgentChecks;
    use SeedsProfiles;
    use SeedsSecrets;

    public function test_a_check_runs_as_the_agent_with_its_addresses_and_secrets_and_leaves_no_file(): void
    {
        $owner = $this->actor();
        $agent = $this->ownedAgent($owner);

        $this->fakeSecrets();

        $secret = $this->savedSecret('made-up-value');

        $profile = $this->profile(['access' => [
            'addresses' => [['address' => '203.0.113.7', 'port' => 22]],
            'grants' => [ProfileSecretGrant::KEY => [$secret->id]],
        ]]);

        $this->dispatch(new AddProfileAgentCommand($profile->id, $agent->actor_id));

        $result = $this->check($owner, $agent, "login '{$secret->token()}'", 'refused made-up-value', 1);

        $this->assertSame(CheckStatus::Failing, $result->status, $result->reason);
        $this->assertSame("refused {$secret->token()}", $result->output);
        $this->assertSame('203.0.113.7:22', $this->started->annotations[ContainerStart::OPEN_ADDRESSES_ANNOTATION]);
        $this->assertStringNotContainsString('made-up-value', serialize($this->started));
        $this->assertSame('made-up-value', $this->files[0]);
        $this->assertDirectoryDoesNotExist($this->started->mounts[0]->source->get());
    }

    public function test_a_secret_the_agent_cannot_use_stops_the_check_before_it_runs(): void
    {
        $owner = $this->actor();
        $agent = $this->ownedAgent($owner);

        $this->fakeSecrets();

        $secret = $this->savedSecret('made-up-value');

        $this->expectNoContainer();

        $target = RecordReference::to(Agent::class, $agent->id);
        $result = $this->domain(AgentCheckRunner::class)->run($owner, $target, "login '{$secret->token()}'");

        $this->assertSame(CheckStatus::CouldNotRun, $result->status);
        $this->assertSame(__('automation.check.reason.secret_missing'), $result->reason);
    }
}
