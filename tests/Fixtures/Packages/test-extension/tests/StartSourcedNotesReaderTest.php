<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Models\Agent;
use Domain\Delegation\DelegationDomain;
use Domain\Delegation\Tests\Support\DispatchesAgents;
use Domain\Integrations\IntegrationsDomain;
use Domain\Integrations\Models\AgentServiceLimit;
use Domain\Integrations\Tests\Support\SeedsServices;
use Domain\TestExtension\Commands\StartSourcedNotesReader\StartSourcedNotesReaderCommand;
use Domain\TestExtension\Data\StartNotesReaderData;
use Domain\TestExtension\TestExtensionDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * An extension starts a child agent that may only read the connected services.
 */
#[RequiresOptionalDomain(DelegationDomain::class)]
#[RequiresOptionalDomain(IntegrationsDomain::class)]
#[TestSubject(StartSourcedNotesReaderCommand::class)]
final class StartSourcedNotesReaderTest extends EngineTestCase
{
    use DispatchesAgents;
    use SeedsServices;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeSecrets();

        $this->artisan('migrate', [
            '--path' => new TestExtensionDomain()->migrations(),
            '--realpath' => true,
        ]);
    }

    public function test_the_child_agent_has_a_list_without_the_service_that_can_change_records(): void
    {
        [$host] = $this->hostWithCheckout();

        $this->weatherAccount($this->actor());

        $data = new StartNotesReaderData($this->readerProfile(), 'What do I buy?');
        $runId = $this->mountedRunOf($host, 'claude');

        $this->asActor($host, function () use ($runId, $data): void {
            $this->app->make(CurrentRun::class)->enter(DriverRun::query()->findOrFail($runId)->asResource());

            $this->dispatch(new StartSourcedNotesReaderCommand($data));
        });

        $child = Agent::query()->started()->sole();
        $limit = AgentServiceLimit::query()->forActors([$child->actor_id])->sole();

        $this->assertSame([], $limit->list()->get());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [TestExtensionDomain::class];
    }
}
