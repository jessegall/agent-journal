<?php

declare(strict_types=1);

namespace Tests\Routes\Connections;

use App\Connections\Data\IntegrationServiceData;
use App\Connections\Integrations\Enums\IntegrationAccountAction;
use App\Connections\Integrations\IntegrationApprovals;
use App\Connections\Integrations\IntegrationPolicy;
use App\Connections\Integrations\IntegrationRegistry;
use App\Connections\Integrations\Values\InstanceBase;
use App\Connections\Integrations\Values\ModuleDigests;
use App\Connections\IntegrationsEnabledCheck;
use App\Http\Pages\Integrations\IntegrationPageBuilder;
use App\Http\Pages\Integrations\IntegrationPageData;
use App\Models\Connections\ExternalAuthorization;
use App\Models\Connections\IntegrationAccount;
use App\Models\Connections\IntegrationApplication;
use App\Support\ActorReference;
use App\Web\Creation\PageFactory;
use Illuminate\Http\Request;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The operator opens the Integrations page once integrations are switched on: one card
 * per shipped module, with nothing ready and no Connect action yet. While integrations are off, nobody sees it.
 */
#[TestsRoute('GET', 'connections.integrations')]
final class IntegrationsGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_page_holds_one_card_per_module_with_no_action_yet(): void
    {
        $this->journal->owner();
        $factory = new PageFactory($this->app);
        $factory->register(IntegrationPageData::class, IntegrationPageBuilder::class);

        $page = $factory->create(IntegrationPageData::class, Request::create('/connections/integrations'));

        $this->assertSame(['github', 'gitlab', 'linear'], array_map(fn ($service) => $service->key, $page->services));
        $this->assertSame([[], [], []], array_map(fn ($service) => $service->actions, $page->services));
        $this->assertSame([true, true, false], array_map(fn ($service) => $service->supportsSelfHosting, $page->services));
    }

    public function test_the_owner_reads_only_their_own_accounts_with_the_actions_their_status_allows(): void
    {
        config(['journal.integrations.callback_origin' => 'https://callbacks.example']);
        $this->journal->owner();
        $owner = ActorReference::forUser($this->journal->ownerUser()->id);
        $other = ActorReference::forUser('01JOTHER000000000000000002');
        $this->connectedAccount($owner, '42');
        $this->connectedAccount($other, '43');
        $factory = new PageFactory($this->app);
        $factory->register(IntegrationPageData::class, IntegrationPageBuilder::class);

        $page = $this->journal->asOwnerReading(fn () => $factory->create(IntegrationPageData::class, Request::create('/connections/integrations')));

        $this->assertSame(['ada'], array_map(fn ($account) => $account->label, $page->accounts->rows));
        $this->assertSame([IntegrationAccountAction::Disconnect], $page->accounts->rows[0]->actions);
        $connect = [IntegrationServiceData::CONNECT];
        $this->assertSame([$connect, $connect, $connect], array_map(fn ($service) => $service->actions, $page->services));
        $this->assertSame(__('integrations.abilities.repository.read'), $page->services[1]->abilities[0]);
        $this->assertNull($page->accounts->nextCursor);
    }

    public function test_while_integrations_are_off_even_the_operator_does_not_see_the_page(): void
    {
        config(['journal.integrations.enabled' => false]);
        $this->journal->owner();
        $owner = $this->journal->ownerUser();

        $this->assertFalse($this->app->make(IntegrationsEnabledCheck::class)->allows($owner));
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

    protected function arrange(TestJournal $journal): RouteCall
    {
        config(['journal.integrations.enabled' => true]);
        $journal->owner()->user('Member');

        return RouteCall::as(Caller::User)
            ->hiddenFrom('Member');
    }
}
