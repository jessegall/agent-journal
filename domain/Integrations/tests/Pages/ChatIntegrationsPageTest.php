<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Pages;

use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Actions\OfferedAction;
use Domain\Integrations\Actions\OfferedActionReader;
use Domain\Integrations\Tests\Support\SeedsServices;
use Inertia\Testing\AssertableInertia;
use Tests\Support\EngineTestCase;

final class ChatIntegrationsPageTest extends EngineTestCase
{
    use SeedsServices;

    public function test_the_owner_lets_the_agents_do_everything_with_an_integration_and_makes_them_ask_again(): void
    {
        $this->fakeSecrets();
        $owner = $this->actor();
        $agent = $this->newActor();
        $account = $this->weatherAccount($owner);
        $chatId = $this->domain(InboxesApi::class)->createFor($owner, 'Weather', [$owner, $agent])->id;

        $this->get(route('chats.integrations', ['inbox' => $chatId]))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('integrations.ownerName', $owner->name())
            ->where('integrations.isOwner', true)
            ->where('integrations.items.0.key', $account->id)
            ->where('integrations.items.0.allowsAll', false)
            ->where('integrations.items.0.switch.disabledReason', null));

        $this->assertTrue($this->offerOf($agent, 'createAlert')->needsApproval);

        $this->post(route('chats.integrations.allow', ['inbox' => $chatId, 'integration' => $account->id]))
            ->assertRedirect(route('chats.integrations', ['inbox' => $chatId]));

        $this->assertTrue($account->fresh()->allowsAllIn([$chatId]));
        $this->assertFalse($this->offerOf($agent, 'createAlert')->needsApproval);

        $this->post(route('chats.integrations.stop', ['inbox' => $chatId, 'integration' => $account->id]));

        $this->assertTrue($this->offerOf($agent, 'createAlert')->needsApproval);
    }

    public function test_anyone_else_in_the_chat_sees_the_switches_held_back_and_is_refused(): void
    {
        $this->fakeSecrets();
        $owner = $this->newActor();
        $account = $this->weatherAccount($owner);
        $member = $this->actor();
        $chatId = $this->domain(InboxesApi::class)->createFor($owner, 'Weather', [$owner, $member])->id;

        $this->get(route('chats.integrations', ['inbox' => $chatId]))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('integrations.isOwner', false)
            ->where('integrations.items.0.switch.disabledReason', __('integrations.frontend.chat_panel.owner_only')));

        $this->withExceptionHandling()
            ->post(route('chats.integrations.allow', ['inbox' => $chatId, 'integration' => $account->id]));

        $this->assertFalse($account->fresh()->allowsAllIn([$chatId]));
    }

    /**
     * The action of the weather service as the agent is offered it.
     */
    private function offerOf(mixed $agent, string $key): OfferedAction
    {
        $offers = $this->app->make(OfferedActionReader::class)->all($agent->actorId());

        return array_values(array_filter($offers, static fn (OfferedAction $offer): bool => $offer->action->key === $key))[0];
    }
}
