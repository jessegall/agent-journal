<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Integrations\Http\Pages\ListedServicePage;
use Domain\JournalLinks\JournalLinksDomain;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[RequiresOptionalDomain(JournalLinksDomain::class)]
#[TestSubject(ListedServicePage::class)]
final class ListedServicePageTest extends EngineTestCase
{
    public function test_a_service_opens_beside_the_list_and_an_unknown_one_is_not_found(): void
    {
        $this->withExceptionHandling();
        $this->actingOwner();

        $this->get('/integrations/built-in/tunler')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('selectedKey', 'tunler')
            ->where('reader.title', 'Tunler')
            ->where('reader.meta', 'Built-in')
            ->has('service')
            ->etc());

        $this->get('/integrations/built-in/nobody')->assertNotFound();
    }

    public function test_the_services_stand_above_the_accounts_for_an_owner_and_for_nobody_else(): void
    {
        $this->withExceptionHandling();
        $this->actingOwner();

        $this->get('/integrations')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.isBlank', false)
            ->where('results.total', 0)
            ->where('results.sections.0.label', 'Built-in')
            ->where('results.items.0.label', 'Tunler')
            ->where('results.items.0.line', 'Tunnel · Not signed in')
            ->where('results.items.1.label', 'ngrok')
            ->etc());

        $this->actingAs($this->newActor());

        $this->get('/integrations')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items', [])
            ->etc());

        $this->get('/integrations/built-in/tunler')->assertNotFound();
    }

    public function test_a_search_leaves_the_services_it_names(): void
    {
        $this->actingOwner();

        $this->get('/integrations?search=ngr')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 1)
            ->where('results.items.0.label', 'ngrok')
            ->etc());
    }
}
