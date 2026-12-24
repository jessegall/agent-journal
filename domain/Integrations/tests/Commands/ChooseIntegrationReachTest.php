<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Records\Exceptions\RecordMissing;
use Domain\Integrations\Commands\ChooseIntegrationReach\ChooseIntegrationReachCommand;
use Domain\Integrations\Data\ChooseIntegrationReachData;
use Domain\Integrations\Enums\IntegrationReach;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Tests\Support\SeedsProposals;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(ChooseIntegrationReachCommand::class)]
final class ChooseIntegrationReachTest extends EngineTestCase
{
    use SeedsProposals;

    public function test_its_owner_uses_it_in_every_chat_and_in_its_own_chat_again(): void
    {
        $account = $this->approvedIntegration(IntegrationReach::OneChat);

        $this->choose($account, IntegrationReach::AllChats, $this->user);

        $this->assertTrue($this->serviceOf($account)->inbox_id->isEmpty());

        $this->choose($account, IntegrationReach::OneChat, $this->user);

        $this->assertSame($this->chatId, $this->serviceOf($account)->inbox_id->get());
    }

    public function test_nobody_else_chooses_where_it_is_used(): void
    {
        $account = $this->approvedIntegration(IntegrationReach::OneChat);

        $this->assertThrows(
            fn () => $this->choose($account, IntegrationReach::AllChats, $this->agent),
            RecordMissing::class,
        );

        $this->assertSame($this->chatId, $this->serviceOf($account)->inbox_id->get());
    }

    public function test_one_its_owner_added_alone_belongs_to_no_chat(): void
    {
        $this->fakeSecrets();

        $owner = $this->actor();
        $account = $this->weatherAccount($owner);

        $this->assertThrows(
            fn () => $this->choose($account, IntegrationReach::OneChat, $owner),
            IntegrationAccountRefused::class,
        );
    }

    public function test_the_page_names_its_chat_and_offers_its_owner_every_chat(): void
    {
        $account = $this->approvedIntegration(IntegrationReach::OneChat);

        $this->actingAs($this->user);

        $overview = $this->get(route('integrations.show', $account->id))->inertiaProps('overview');

        $this->assertSame('Weather', $overview['usedIn']);

        $this->assertSame(
            ['Weather', IntegrationReach::AllChats->label()],
            array_column($overview['reaches'], 'label'),
        );

        $this->assertSame([true, false], array_column($overview['reaches'], 'isCurrent'));
    }

    /**
     * Has the actor choose where the integration is used.
     */
    private function choose(IntegrationAccount $account, IntegrationReach $reach, Actor $actor): void
    {
        $command = new ChooseIntegrationReachCommand($this->serviceOf($account)->id, ChooseIntegrationReachData::new($reach));

        $this->asActor($actor, fn () => $this->dispatch($command));
    }
}
