<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Machinery\Web;

use App\Domains\DomainRegistry;
use Domain\Plans\Enums\PlanType;
use Domain\Plans\Models\Plan;
use Domain\Plans\Tests\TestCase;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\Settings\SwitchesDomainsOff;

/**
 * While Plans is switched off its pages and actions answer 404, its section on Chat's page and its navigation with
 * their counts are left out before their readers run, and other domains' pages are unchanged.
 */
#[TestsMachinery(DomainRegistry::class)]
final class DomainRegistrySwitchPagesTest extends TestCase
{
    use RefreshHookDatabase;
    use SwitchesDomainsOff;

    /**
     * The domains this test uses beside core.
     */
    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...DomainRegistry::installedClasses(dirname(__DIR__, 5)));
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->installProfiles()->owner();
    }

    public function test_a_switched_off_domain_s_page_leads_to_its_switch_its_actions_find_nothing_and_others_stay(): void
    {
        $plan = Plan::factory()->create(['title' => 'Kept', 'type' => PlanType::Build]);
        $this->switchDomainOff('plans');

        $this->actingAs($this->journal->ownerUser())->get('/plans')
            ->assertRedirect(route('settings.group', ['settingGroup' => DomainRegistry::switchKeyOf('Plans')], false));

        $this->actingAs($this->journal->ownerUser())->post("/plans/{$plan->number}/start")->assertNotFound();
        $this->actingAs($this->journal->ownerUser())->get('/rules')->assertOk();
    }
}
