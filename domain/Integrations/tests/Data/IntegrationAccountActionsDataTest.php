<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Data;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Data\IntegrationAccountActionsData;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Tests\Support\SeedsIntegrations;

#[Tests(IntegrationAccountActionsData::class)]
final class IntegrationAccountActionsDataTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_a_connected_account_offers_approve_reads_and_clone_and_disconnect_last_naming_who_it_is_for(): void
    {
        $this->fakeGithub();

        $actor = $this->actor();
        $account = IntegrationAccount::query()->findOrFail($this->connectedAccount($actor)->id);
        $recipient = $this->app->make(ActorNameReader::class)->nameOf($actor->actorId());

        $actions = IntegrationAccountActionsData::from($account);

        $this->assertSame(route('integrations.approve', $account->id), $actions->primaryActions[0]->href->get());
        $this->assertNotSame([], $actions->forms);
        $this->assertSame(__('integrations.form.disconnect'), $actions->delete->get()->label);
        $this->assertStringContainsString($recipient, $actions->delete->get()->confirm->get());
        $this->assertTrue($actions->delete->get()->isDangerous);
    }

    public function test_a_removed_service_leaves_the_account_visible_and_disconnectable_but_unused(): void
    {
        $this->fakeGithub();

        $account = IntegrationAccount::query()->findOrFail($this->connectedAccount($this->actor())->id);

        $this->removeServices();

        $actions = IntegrationAccountActionsData::from($account);
        $reader = $account->toRecordReader();

        $this->assertSame([], $actions->forms);
        $this->assertTrue($actions->delete->isDefined());
        $this->assertFalse($account->canClone());
        $this->assertContains(__('integrations.account.unavailable'), $reader->facts);
    }
}
