<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Mcp;

use Domain\Integrations\Enums\IntegrationProposalStatus;
use Domain\Integrations\Exceptions\IntegrationProposalRefused;
use Domain\Integrations\Mcp\Tools\CreateIntegrationProposalTool;
use Domain\Integrations\Models\IntegrationProposal;
use Domain\Integrations\Tests\Support\SeedsProposedChanges;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(CreateIntegrationProposalTool::class)]
final class ProposeIntegrationChangeTest extends EngineTestCase
{
    use SeedsProposedChanges;

    public function test_what_the_agent_leaves_out_stays_and_what_it_names_changes(): void
    {
        $this->startChanging();

        $this->proposeChange()
            ->assertHasNoErrors()
            ->assertSee('"needsKey":false')
            ->assertSee('"change":"changed"')
            ->assertSee('"change":"new"');

        $proposal = IntegrationProposal::query()->sole();
        $actions = array_column($proposal->reading->actions, 'key');

        sort($actions);

        $this->assertSame(['createAlert', 'forecast', 'warnings'], $actions);
        $this->assertSame($this->account->id, $proposal->getService()->account_id);
        $this->assertSame($this->serviceOf($this->account)->version, $proposal->base_version->get());
        $this->assertSame(1, $this->serviceOf($this->account)->version);
    }

    public function test_an_action_is_removed_without_a_spec(): void
    {
        $proposal = $this->proposedChange([
            'openapi' => null,
            'removeActions' => ['createAlert'],
        ]);

        $this->assertSame(['forecast'], array_column($proposal->reading->actions, 'key'));

        $this->proposeChange([
            'openapi' => null,
            'removeActions' => ['gone'],
        ])
            ->assertHasErrors([IntegrationProposalRefused::unknownRemovedActions(['gone'])->getMessage()]);
    }

    public function test_another_address_or_another_way_to_sign_in_needs_the_key_again(): void
    {
        $this->startChanging();

        $this->proposeChange([
            'openapi' => null,
            'address' => 'https://tools.weather.example/v2',
        ])
            ->assertHasNoErrors()
            ->assertSee('"needsKey":true');

        $specification = json_decode($this->changedSpecification(), true, flags: JSON_THROW_ON_ERROR);

        $specification['components']['securitySchemes']['key'] = [
            'type' => 'apiKey',
            'in' => 'header',
            'name' => 'X-Weather-Key',
        ];

        $this->proposeChange(['openapi' => json_encode($specification, JSON_THROW_ON_ERROR)])
            ->assertHasNoErrors()
            ->assertSee('"needsKey":true');
    }

    public function test_a_change_that_changes_nothing_is_refused(): void
    {
        $this->startChanging();

        $this->proposeChange(['openapi' => $this->weatherSpecification()])
            ->assertHasErrors([IntegrationProposalRefused::withoutChange()->getMessage()]);

        $this->proposeChange(['openapi' => null])
            ->assertHasErrors([IntegrationProposalRefused::withoutChange()->getMessage()]);

        $this->proposeChange([
            'openapi' => null,
            'name' => 'Forecasts',
        ])->assertHasNoErrors();
    }

    public function test_an_integration_of_someone_else_is_not_found(): void
    {
        $this->startChanging();

        $this->account = $this->weatherAccount($this->newActor());

        $this->proposeChange()
            ->assertHasErrors([IntegrationProposalRefused::unknownIntegration()->getMessage()]);
    }

    public function test_a_newer_change_of_the_same_integration_replaces_the_one_that_waits(): void
    {
        $first = $this->proposedChange();

        $this->proposeChange([
            'openapi' => null,
            'removeActions' => ['createAlert'],
        ])->assertHasNoErrors();

        $newer = IntegrationProposal::query()->waiting()->sole();

        $this->assertSame(IntegrationProposalStatus::Replaced, $first->fresh()->status);
        $this->assertSame($newer->id, $first->fresh()->newerChange()->get()->id);

        $this->propose()->assertHasNoErrors();

        $this->assertTrue($newer->fresh()->isWaiting());
    }
}
