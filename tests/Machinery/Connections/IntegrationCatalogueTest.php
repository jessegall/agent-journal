<?php

declare(strict_types=1);

namespace Tests\Machinery\Connections;

use App\Connections\Data\IntegrationCatalogueData;
use App\Connections\Data\IntegrationServiceData;
use App\Connections\Integrations\Enums\IntegrationAccountAction;
use App\Connections\Integrations\IntegrationApprovals;
use App\Connections\Integrations\IntegrationCatalogue;
use App\Connections\Integrations\IntegrationPolicy;
use App\Connections\Integrations\IntegrationRegistry;
use App\Connections\Integrations\Values\InstanceBase;
use App\Connections\Integrations\Values\ModuleDigests;
use App\Models\Connections\ExternalAuthorization;
use App\Models\Connections\IntegrationAccount;
use App\Models\Connections\IntegrationApplication;
use App\Settings\CoreSettings;
use App\Settings\SettingRegistry;
use App\Support\ActorReference;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The Integrations catalogue holds one card per shipped module and only the owner's own accounts, each with the
 * actions its status allows; Connect is offered only once the journal has a callback address.
 */
#[TestsMachinery(IntegrationCatalogue::class)]
final class IntegrationCatalogueTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_catalogue_holds_one_card_per_module_with_no_action_yet(): void
    {
        $this->journal->owner();
        $page = $this->catalogueOf(ActorReference::forUser($this->journal->ownerUser()->id));

        $this->assertSame(['github', 'gitlab', 'linear'], array_map(fn ($service) => $service->key, $page->services));
        $this->assertSame([[], [], []], array_map(fn ($service) => $service->actions, $page->services));
        $this->assertSame([true, true, false], array_map(fn ($service) => $service->supportsSelfHosting, $page->services));
    }

    public function test_the_owner_reads_only_their_own_accounts_with_the_actions_their_status_allows(): void
    {
        $this->journal->owner()->setting(
            SettingRegistry::CORE,
            $this->app->make(CoreSettings::class)->tunnelAddress,
            'https://callbacks.example',
        );
        $owner = ActorReference::forUser($this->journal->ownerUser()->id);
        $other = ActorReference::forUser('01JOTHER000000000000000002');
        $this->connectedAccount($owner, '42');
        $this->connectedAccount($other, '43');
        $page = $this->catalogueOf($owner);

        $this->assertSame(['ada'], array_map(fn ($account) => $account->label, $page->accounts->rows));
        $this->assertSame([IntegrationAccountAction::Disconnect], $page->accounts->rows[0]->actions);
        $connect = [IntegrationServiceData::CONNECT];
        $this->assertSame([$connect, $connect, $connect], array_map(fn ($service) => $service->actions, $page->services));
        $this->assertSame(__('integrations.abilities.repository.read'), $page->services[1]->abilities[0]);
        $this->assertNull($page->accounts->nextCursor);
    }

    private function connectedAccount(ActorReference $owner, string $subject): void
    {
        $gitlab = $this->app->make(IntegrationRegistry::class)->get('gitlab')->definition;
        $policy = IntegrationPolicy::of(
            $gitlab,
            $gitlab->addressesAt(InstanceBase::fromHttps('https://gitlab.com')),
            'client-1',
            'https://callbacks.example/integrations/callback/gitlab/authorization',
            new ModuleDigests('manifest', 'code'),
        );
        $application = IntegrationApplication::create($owner, $policy, 'https://callbacks.example', $this->app->make(IntegrationApprovals::class)->approve($policy));
        $authorization = ExternalAuthorization::create($owner, 'https://gitlab.com', 'client-1', $subject, ExternalAuthorization::NO_TENANT);
        IntegrationAccount::create($owner, $application, $authorization, $subject === '42' ? 'ada' : 'grace', ['read_api'], "grant-{$subject}");
    }

    private function catalogueOf(ActorReference $owner): IntegrationCatalogueData
    {
        return $this->app->make(IntegrationCatalogue::class)->forOwner($owner, '');
    }
}
