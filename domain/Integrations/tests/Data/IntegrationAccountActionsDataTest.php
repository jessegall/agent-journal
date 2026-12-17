<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Data;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Data\IntegrationAccountActionsData;
use Domain\Integrations\IntegrationRegistry;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\IntegrationManifestReader;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Filesystem\Filesystem;

#[Tests(IntegrationAccountActionsData::class)]
final class IntegrationAccountActionsDataTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_a_connected_account_offers_clone_and_disconnect_last_naming_who_it_is_for(): void
    {
        $this->fakeGithub();

        $actor = $this->actor();
        $account = IntegrationAccount::query()->findOrFail($this->connectedAccount($actor)->id);
        $recipient = $this->app->make(ActorNameReader::class)->nameOf($actor->getKey());

        $actions = IntegrationAccountActionsData::from($account);

        $this->assertNotSame([], $actions->forms);
        $this->assertSame(__('integrations.form.disconnect'), $actions->delete?->label);
        $this->assertStringContainsString($recipient, (string) $actions->delete?->confirm);
        $this->assertTrue($actions->delete?->isDangerous);
    }

    public function test_a_withdrawn_service_leaves_the_account_visible_and_disconnectable_but_unused(): void
    {
        $this->fakeGithub();

        $account = IntegrationAccount::query()->findOrFail($this->connectedAccount($this->actor())->id);
        $folder = storage_path('framework/testing/no-services-'.uniqid());

        new Filesystem()->ensureDirectoryExists($folder);
        $this->app->instance(IntegrationRegistry::class, new IntegrationRegistry($this->app->make(IntegrationManifestReader::class), $folder));

        $actions = IntegrationAccountActionsData::from($account);
        $reader = $account->toRecordReader();

        $this->assertSame([], $actions->forms);
        $this->assertNotNull($actions->delete);
        $this->assertFalse($account->canClone());
        $this->assertContains(__('integrations.account.unavailable'), $reader->facts);

        new Filesystem()->deleteDirectory($folder);
    }
}
