<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use Domain\Integrations\Data\ServiceDraftData;
use Domain\Integrations\Enums\IntegrationProposalStatus;
use Domain\Integrations\Enums\IntegrationReach;
use Domain\Integrations\Http\Controllers\ApproveServiceController;
use Domain\Integrations\Models\DescribedService;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\IntegrationProposal;
use Domain\Integrations\Tests\Support\SeedsProposals;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(ApproveServiceController::class)]
final class ApproveServiceControllerTest extends EngineTestCase
{
    use SeedsProposals;

    public function test_the_key_the_name_and_the_ticked_actions_become_an_integration_of_this_chat(): void
    {
        $proposal = $this->proposal();
        $draft = ServiceDraftData::ofProposal($proposal);

        $this->drafts()->keep($draft);

        $this->post(route('integrations.services.sign-in', $draft->id), [
            'choice' => $draft->reading->signIns[0]->key,
            'values' => ['key' => self::WEATHER_KEY],
        ])->assertSessionHasNoErrors();

        $this->approve($draft, [
            'name' => 'My weather',
            'reach' => IntegrationReach::OneChat->value,
            'chosen' => [
                'isAll' => true,
                'except' => ['createAlert'],
            ],
        ]);

        $account = IntegrationAccount::query()->sole();

        $this->assertSame('My weather', $account->service_name);
        $this->assertSame(['forecast'], array_column($this->serviceOf($account)->definition->actions, 'key'));
        $this->assertSame($this->chatId, $this->serviceOf($account)->inbox_id->get());
        $this->assertTrue($account->secret_reference->isDefined());
        $this->assertSame(IntegrationProposalStatus::Approved, $proposal->fresh()->status);
    }

    public function test_an_integration_for_all_chats_names_no_chat(): void
    {
        $this->startProposing();

        $this->propose(['openapi' => $this->weatherSpecification(['security' => []])])->assertHasNoErrors();

        $draft = ServiceDraftData::ofProposal(IntegrationProposal::query()->sole());

        $this->drafts()->keep($draft);

        $this->approve($draft, [
            'name' => 'Weather',
            'reach' => IntegrationReach::AllChats->value,
            'chosen' => ['isAll' => true],
        ]);

        $this->assertTrue(DescribedService::query()->sole()->inbox_id->isEmpty());
    }

    /**
     * Approves the draft with the values of the form, back on the page it came from.
     *
     * @param  ServiceDraftData  $draft
     * @param  array<string, mixed>  $values
     */
    private function approve(ServiceDraftData $draft, array $values): void
    {
        $chat = url("/chats/{$this->chatId}");

        $this->from($chat)->post(route('integrations.services.approve', $draft->id), $values)
            ->assertSessionHasNoErrors()
            ->assertRedirect($chat);
    }
}
