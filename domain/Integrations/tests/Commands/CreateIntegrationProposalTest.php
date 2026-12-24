<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use Domain\Integrations\Commands\CreateIntegrationProposal\CreateIntegrationProposalCommand;
use Domain\Integrations\Commands\RefuseIntegrationProposal\RefuseIntegrationProposalCommand;
use Domain\Integrations\Data\CreateIntegrationProposalData;
use Domain\Integrations\Models\IntegrationProposal;
use Domain\Integrations\Tests\Support\SeedsProposals;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;
use Tests\Support\PrunesRecords;

#[CommandTest(CreateIntegrationProposalCommand::class)]
final class CreateIntegrationProposalTest extends EngineTestCase
{
    use PrunesRecords;
    use SeedsProposals;

    public function test_the_name_and_the_address_the_agent_gives_go_before_those_of_the_spec(): void
    {
        $this->startProposing();

        $data = CreateIntegrationProposalData::new(
            'Look up the weather',
            $this->weatherSpecification(['servers' => []]),
            name: 'Forecasts',
            address: 'https://api.weather.example/v2/',
        );

        $this->asActor($this->agent, function () use ($data): void {
            $this->workInRun($this->agent, $this->chatId);

            $this->dispatch(new CreateIntegrationProposalCommand($data));
        });

        $proposal = IntegrationProposal::query()->sole();

        $this->assertSame('Forecasts', $proposal->name);
        $this->assertSame('https://api.weather.example/v2', $proposal->reading->destination);
    }

    public function test_only_the_newest_ended_proposals_are_kept_and_one_that_waits_always(): void
    {
        $this->startProposing();

        foreach (['First', 'Second', 'Third'] as $name) {
            $this->propose(['name' => $name])->assertHasNoErrors();

            $this->travel(1)->seconds();
        }

        $waitingId = IntegrationProposal::query()->waiting()->sole()->id;

        $this->dispatch(new RefuseIntegrationProposalCommand($waitingId));
        $this->propose()->assertHasNoErrors();

        $this->pruneKeeping(IntegrationProposal::KEPT, 1);

        $kept = IntegrationProposal::query()->pluck('name')->all();

        $this->assertEqualsCanonicalizing(['Third', 'Weather'], $kept);
    }
}
