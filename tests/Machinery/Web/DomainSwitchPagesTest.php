<?php

declare(strict_types=1);

namespace Tests\Machinery\Web;

use App\Support\DomainRegistry;
use App\Web\Creation\PageFactory;
use Domain\Plans\Enums\PlanType;
use Domain\Plans\Models\Plan;
use Tests\Fixtures\Modules\Notes\Data\NotesPageData;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\Settings\SwitchesDomainsOff;
use Tests\TestCase;

/**
 * While Plans is switched off its pages and actions answer 404, its section on Chat's page and its navigation with
 * their counts are left out before their readers run, and other domains' pages are unchanged.
 */
#[TestsMachinery(DomainRegistry::class)]
final class DomainSwitchPagesTest extends TestCase
{
    use RefreshHookDatabase;
    use SwitchesDomainsOff;

    /**
     * The domains this test uses beside core.
     */
    protected static function bootedDomains(): array
    {
        return DomainRegistry::installedClasses(dirname(__DIR__, 3));
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->installProfiles()->owner();
    }

    public function test_pages_and_actions_of_a_switched_off_domain_answer_not_found_and_others_stay(): void
    {
        $plan = Plan::factory()->create(['title' => 'Kept', 'type' => PlanType::Build]);
        $this->switchDomainOff('plans');

        $this->actingAs($this->journal->ownerUser())->get('/plans')->assertNotFound();
        $this->actingAs($this->journal->ownerUser())->post("/plans/{$plan->number}/start")->assertNotFound();
        $this->actingAs($this->journal->ownerUser())->get('/rules')->assertOk();
    }

    public function test_unbooted_modules_have_no_registration_in_the_page_factory(): void
    {
        $pages = $this->app->make(PageFactory::class);

        $this->assertFalse($this->app->make(DomainRegistry::class)->has('Notes'));
        $this->assertFalse($pages->hasBuilderFor(NotesPageData::class));
        $this->assertSame($pages, $this->app->make(PageFactory::class));
    }
}
