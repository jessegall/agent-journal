<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Cards;

use Domain\Chat\Tests\Support\OpensCards;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Actions\OfferedAction;
use Domain\Integrations\Actions\OfferedActionReader;
use Domain\Integrations\Dto\TurnChats;
use Domain\Integrations\Http\Cards\IntegrationsCard;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Domain\Integrations\Tests\Support\SeedsServices;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(IntegrationsCard::class)]
final class IntegrationsCardTest extends EngineTestCase
{
    use OpensCards;
    use SeedsIntegrations;
    use SeedsServices;

    public function test_the_owner_lets_the_agents_do_everything_with_an_integration_and_makes_them_ask_again(): void
    {
        $this->fakeSecrets();

        $owner = $this->actor();
        $agent = $this->newActor();
        $account = $this->weatherAccount($owner);
        $chatId = $this->domain(InboxesApi::class)->createFor($owner, 'Weather', [$owner, $agent])->id;

        $this->workInRun($agent, $chatId);

        $shown = $this->cardIn($chatId, IntegrationsCard::class)['integrations'];

        $this->assertSame($owner->name(), $shown['ownerName']);
        $this->assertTrue($shown['isOwner']);
        $this->assertSame($account->id, $shown['items'][0]['key']);
        $this->assertFalse($shown['items'][0]['isOn']);
        $this->assertNull($shown['items'][0]['switch']['disabledReason']);
        $this->assertSame([IntegrationsCard::valueName('integrations')], $shown['items'][0]['switch']['only']);

        $this->assertTrue($this->offerOf($agent, 'createAlert')->needsApproval);

        $this->from(route('chats.show', $chatId))
            ->post(route('chats.integrations.allow', [
                'inbox' => $chatId,
                'integration' => $account->id,
            ]))
            ->assertRedirect(route('chats.show', $chatId));

        $this->assertTrue($this->serviceOf($account)->allowsAllIn(new TurnChats([$chatId])));
        $this->assertFalse($this->offerOf($agent, 'createAlert')->needsApproval);

        $this->post(route('chats.integrations.stop', [
            'inbox' => $chatId,
            'integration' => $account->id,
        ]));

        $this->assertTrue($this->offerOf($agent, 'createAlert')->needsApproval);
    }

    public function test_anyone_else_in_the_chat_sees_the_switches_held_back_and_is_refused(): void
    {
        $this->fakeSecrets();

        $owner = $this->newActor();
        $account = $this->weatherAccount($owner);
        $member = $this->actor();
        $chatId = $this->domain(InboxesApi::class)->createFor($owner, 'Weather', [$owner, $member])->id;

        $shown = $this->cardIn($chatId, IntegrationsCard::class)['integrations'];

        $this->assertFalse($shown['isOwner']);

        $this->assertSame(
            __('integrations.frontend.chat_panel.owner_only'),
            $shown['items'][0]['switch']['disabledReason'],
        );

        $this->withExceptionHandling()
            ->post(route('chats.integrations.allow', [
                'inbox' => $chatId,
                'integration' => $account->id,
            ]));

        $this->assertFalse($this->serviceOf($account)->allowsAllIn(new TurnChats([$chatId])));
    }

    public function test_the_owner_chooses_the_github_account_the_agents_of_the_chat_work_with(): void
    {
        $this->setUpSeedsIntegrations();
        $this->fakeSecrets();
        $this->fakeGithub();

        $owner = $this->actor();
        $account = $this->connectedAccount($owner);
        $chatId = $this->domain(InboxesApi::class)->createFor($owner, 'Work', [$owner, $this->newActor()])->id;

        $item = $this->cardIn($chatId, IntegrationsCard::class)['integrations']['items'][0];

        $this->assertStringContainsString(self::FAKE_LOGIN, $item['name']);
        $this->assertSame(__('integrations.frontend.chat_panel.use_here'), $item['switch']['label']);
        $this->assertFalse($item['isOn']);

        $address = ['inbox' => $chatId, 'integration' => $account->id];

        $this->post(route('chats.integrations.github.use', $address))->assertRedirect();

        $this->assertTrue($this->cardIn($chatId, IntegrationsCard::class)['integrations']['items'][0]['isOn']);

        $this->post(route('chats.integrations.github.leave', $address))->assertRedirect();

        $this->assertFalse($this->cardIn($chatId, IntegrationsCard::class)['integrations']['items'][0]['isOn']);
    }

    public function test_the_button_is_marked_for_the_owner_alone_while_an_integration_waits_for_a_sign_in(): void
    {
        $this->fakeSecrets();

        $member = $this->newActor();
        $owner = $this->actor();
        $chatId = $this->domain(InboxesApi::class)->createFor($owner, 'Weather', [$owner, $member])->id;

        $this->weatherAccount($owner);

        $this->assertFalse($this->badgeIn($chatId, IntegrationsCard::class)['needsViewer']);

        $this->waitingAccount($owner);

        $this->assertTrue($this->badgeIn($chatId, IntegrationsCard::class)['needsViewer']);

        $this->actingAs($member);
        $this->current()->actAs($member);

        $this->assertFalse($this->badgeIn($chatId, IntegrationsCard::class)['needsViewer']);
    }

    /**
     * The action of the weather service as the agent is offered it.
     */
    private function offerOf(mixed $agent, string $key): OfferedAction
    {
        $offers = $this->app->make(OfferedActionReader::class)->all($agent->actorId());

        return array_values(
            array_filter($offers, static fn (OfferedAction $offer): bool => $offer->action->key === $key),
        )[0];
    }
}
