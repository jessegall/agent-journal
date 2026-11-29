<?php

declare(strict_types=1);

namespace Tests\Routes\Connections;

use App\Connections\IntegrationsEnabledCheck;
use App\Http\Pages\Integrations\IntegrationPageBuilder;
use App\Http\Pages\Integrations\IntegrationPageData;
use App\Web\Creation\PageFactory;
use Illuminate\Http\Request;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The operator opens the Integrations page once integrations are switched on (doc 169 revision 5, section 11): one card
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

    public function test_while_integrations_are_off_even_the_operator_does_not_see_the_page(): void
    {
        config(['journal.integrations.enabled' => false]);
        $this->journal->owner();
        $owner = $this->journal->ownerUser();

        $this->assertFalse($this->app->make(IntegrationsEnabledCheck::class)->allows($owner));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        config(['journal.integrations.enabled' => true]);
        $journal->owner()->user('Member');

        return RouteCall::as(Caller::User)
            ->hiddenFrom('Member');
    }
}
